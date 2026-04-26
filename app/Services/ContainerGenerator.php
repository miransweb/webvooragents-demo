<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Exceptions\GenerationFailedException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Settings as SpreadsheetSettings;

/**
 * Orchestreert upload-flow: Excel → (één gebundelde Claude tool-call) → container op disk.
 * Atomic write via .tmp-{slug}/ + rename(). Slug-collision guard tegen seed-overschrijven.
 */
final class ContainerGenerator
{
    private const SEED_PROTECTED_SLUGS = ['houtwerk-amsterdam'];

    public function __construct(
        private readonly AnthropicClient $anthropic,
        private readonly string $storagePath,
    ) {
    }

    /**
     * Genereer een container uit een Excel + seller-blurb.
     *
     * @param callable(string $stage, array $data): void $onProgress event-callback (stage-labels)
     * @return string slug van de gegenereerde container
     * @throws GenerationFailedException
     */
    public function generate(string $excelPath, string $sellerBlurb, callable $onProgress): string
    {
        $slug = $this->buildEphemeralSlug();

        $this->guardSeedCollision($slug);

        $tmpDir = $this->storagePath . '/.tmp-' . $slug;
        $finalDir = $this->storagePath . '/' . $slug;

        $this->makeDir($tmpDir);

        try {
            $onProgress('parsing', ['message' => 'Excel uitlezen…']);
            $rows = $this->parseExcel($excelPath);

            $onProgress('generating', ['message' => 'AI genereert container-bestanden…']);
            $generated = $this->callClaudeBundled($rows, $sellerBlurb, $onProgress);

            $onProgress('writing', ['message' => 'Container schrijven…']);
            $this->writeContainerFiles($tmpDir, $slug, $generated, $sellerBlurb);

            if (is_dir($finalDir)) {
                $this->removeDir($finalDir);
            }
            if (!rename($tmpDir, $finalDir)) {
                throw new GenerationFailedException('Atomic rename faalde', 'writing');
            }

            // Pointer-bestand voor de preview-route: laatste demo-upload wordt zichtbaar
            // op de homepage-tegel "Bekijk de container" zodat de bezoeker zijn eigen
            // tekst-aanpassingen direct ziet (foto's blijven uit de seed komen).
            @file_put_contents(
                $this->storagePath . '/.latest-demo',
                $slug
            );

            $onProgress('complete', ['slug' => $slug]);
            return $slug;
        } catch (\Throwable $e) {
            if (is_dir($tmpDir)) {
                $this->removeDir($tmpDir);
            }
            $stage = $e instanceof GenerationFailedException ? $e->stage : 'unknown';
            throw new GenerationFailedException(
                'Container-generatie mislukt in stage "' . $stage . '": ' . $e->getMessage(),
                $stage,
                $e,
            );
        }
    }

    private function buildEphemeralSlug(): string
    {
        return 'demo-' . substr(hash('sha256', (string) microtime(true)), 0, 10);
    }

    private function guardSeedCollision(string $slug): void
    {
        if (in_array($slug, self::SEED_PROTECTED_SLUGS, true)) {
            throw new GenerationFailedException(
                "Slug '{$slug}' is beschermd — upload zou seed overschrijven.",
                'validating'
            );
        }
    }

    /**
     * @return list<array<string, string|int|float|null>>
     */
    private function parseExcel(string $path): array
    {
        if (!is_file($path)) {
            throw new GenerationFailedException('Excel-bestand bestaat niet', 'parsing');
        }

        // XXE-bescherming — laad geen externe entiteiten
        SpreadsheetSettings::setLibXmlLoaderOptions(LIBXML_NONET | LIBXML_DTDLOAD);

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            if ($reader instanceof XlsxReader) {
                $reader->setReadEmptyCells(false);
            }
            $spreadsheet = $reader->load($path);
        } catch (\Throwable $e) {
            throw new GenerationFailedException('Excel niet leesbaar: ' . $e->getMessage(), 'parsing', $e);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true, false);

        if (count($data) < 2) {
            throw new GenerationFailedException('Excel bevat geen rijen met data', 'parsing');
        }

        $headers = array_map(fn($v) => is_string($v) ? trim($v) : (string) $v, $data[0]);
        $rows = [];

        for ($i = 1; $i < count($data); $i++) {
            $row = $data[$i];
            if ($this->rowIsEmpty($row)) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $header) {
                if ($header === '') {
                    continue;
                }
                $assoc[$header] = $row[$idx] ?? null;
            }
            $rows[] = $assoc;
        }

        if (count($rows) === 0) {
            throw new GenerationFailedException('Geen productrijen gevonden', 'parsing');
        }

        if (count($rows) > 100) {
            throw new GenerationFailedException('Meer dan 100 rijen — limiet overschreden voor demo', 'parsing');
        }

        return $rows;
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell !== null && $cell !== '') {
                return false;
            }
        }
        return true;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param callable(string, array): void $onProgress
     * @return array<string, mixed>  ['products'=>..., 'seller_md'=>..., 'agent_config'=>..., 'discovery'=>...]
     */
    private function callClaudeBundled(array $rows, string $sellerBlurb, callable $onProgress): array
    {
        $toolSchema = $this->bundledToolSchema();

        $userMessage = "De verkoper heeft een Excel geüpload met deze rijen (JSON):\n\n"
            . json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            . "\n\nEn deze blurb over zichzelf (ENIGE bron voor seller.md):\n\n---\n"
            . $sellerBlurb
            . "\n---\n\nMaak de agent-leesbare containerbestanden in nette Nederlandse vocative tone, "
            . "concreet en niet-opsmukkend.";

        $system = "Je bent een data-normalizer voor WebVoorAgents. "
            . "Je zet ruwe producttabellen om in gestructureerde agent-leesbare data. "
            . "Je schrijft geen HTML. Je roept exact één tool aan: emit_container.\n\n"
            . "STRIKTE FEITELIJKHEID — overtreed dit niet:\n"
            . "1. Verzin GEEN producten die niet in de rijen staan.\n"
            . "2. Verzin GEEN feiten over de verkoper die niet in de blurb of producten staan. "
            . "Geen jaartallen, locaties, certificeringen, klanten, prijzen of werkwijze die niet expliciet "
            . "uit de input zijn af te leiden.\n"
            . "3. Bij twijfel: laat het weg of houd het abstract. Liever een korte, eerlijke seller.md "
            . "dan een rijke maar deels gefabriceerde.\n"
            . "4. seller.md mag de blurb herformuleren, structureren en aanvullen met materiaal-/levertijd-"
            . "observaties uit de productdata — maar niets toevoegen wat niet in beide bronnen staat.";

        $onProgress('generating', ['stage' => 'calling_claude']);

        $input = $this->anthropic->toolCall(
            messages: [
                ['role' => 'user', 'content' => $userMessage],
            ],
            toolSchema: $toolSchema,
            extraOpts: [
                'system' => $system,
                'max_tokens' => 8192,
            ],
        );

        $this->validateBundledResult($input);

        return $input;
    }

    private function bundledToolSchema(): array
    {
        return [
            'name' => 'emit_container',
            'description' => 'Emit all agent-readable container files in one structured call.',
            'input_schema' => [
                'type' => 'object',
                'required' => ['products', 'seller_md', 'agent_config', 'discovery'],
                'properties' => [
                    'products' => [
                        'type' => 'array',
                        'description' => 'Normalized products — stabiele IDs, prijzen, categorieën.',
                        'items' => [
                            'type' => 'object',
                            'required' => ['id', 'name', 'category', 'price', 'description'],
                            'properties' => [
                                'id' => ['type' => 'string', 'description' => 'kebab-case stabiele ID'],
                                'name' => ['type' => 'string'],
                                'category' => ['type' => 'string'],
                                'material' => ['type' => 'string'],
                                'dimensions' => ['type' => 'string'],
                                'price' => ['type' => 'number'],
                                'currency' => ['type' => 'string', 'default' => 'EUR'],
                                'in_stock' => ['type' => 'boolean'],
                                'lead_time_weeks' => ['type' => 'integer'],
                                'description' => ['type' => 'string'],
                                'keywords' => [
                                    'type' => 'array',
                                    'items' => ['type' => 'string'],
                                ],
                            ],
                        ],
                    ],
                    'seller_md' => [
                        'type' => 'string',
                        'description' => 'Verrijkte seller-story in Markdown met frontmatter.',
                    ],
                    'agent_config' => [
                        'type' => 'object',
                        'description' => 'Tone, do/don\'t, aanbevolen vragen voor AI-agents.',
                        'required' => ['tone', 'rules', 'do_not'],
                        'properties' => [
                            'tone' => ['type' => 'object'],
                            'style_examples' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'rules' => ['type' => 'object'],
                            'do_not' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'recommended_questions_from_visitors' => [
                                'type' => 'array',
                                'items' => ['type' => 'string'],
                            ],
                        ],
                    ],
                    'discovery' => [
                        'type' => 'object',
                        'required' => ['keywords', 'categories'],
                        'properties' => [
                            'keywords' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'categories' => [
                                'type' => 'array',
                                'items' => ['type' => 'object'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function validateBundledResult(array $input): void
    {
        $required = ['products', 'seller_md', 'agent_config', 'discovery'];
        foreach ($required as $key) {
            if (!isset($input[$key])) {
                throw new GenerationFailedException("Claude-output mist verplicht veld: {$key}", 'generating');
            }
        }
        if (!is_array($input['products']) || count($input['products']) === 0) {
            throw new GenerationFailedException('Claude-output heeft geen producten', 'generating');
        }
    }

    private function writeContainerFiles(string $tmpDir, string $slug, array $generated, string $originalBlurb = ''): void
    {
        $now = date('c');
        $version = date('Y-m-d-His');

        $manifest = [
            'slug' => $slug,
            'name' => $generated['manifest_name'] ?? 'Ephemeral upload ' . $slug,
            'type' => 'shop',
            'language' => 'nl',
            'schema_version' => '1.0',
            'container_version' => $version,
            'generated_at' => $now,
            'agent_leesbaar' => true,
            'source' => 'demo-upload',
            'original_blurb' => $originalBlurb,
        ];

        $productsPayload = [
            'version' => $version,
            'count' => count($generated['products']),
            'products' => $generated['products'],
        ];

        $aiContainer = [
            '$schema' => 'https://webvooragents.nl/schemas/ai-container/v1',
            'format' => 'webvooragents-container',
            'version' => '1.0',
            'slug' => $slug,
            'name' => $manifest['name'],
            'type' => 'shop',
            'language' => 'nl',
            'resources' => [
                'manifest' => 'manifest.json',
                'seller' => 'seller.md',
                'products' => 'products.json',
                'agent_config' => 'agent.json',
                'discovery' => 'discovery.json',
                'llms' => 'llms.txt',
            ],
        ];

        $llmsTxt = "# {$manifest['name']}\n\n"
            . "> Agent-leesbare container, gegenereerd via WebVoorAgents.\n\n"
            . "## Bronnen\n\n"
            . "- [products.json](products.json): productdata\n"
            . "- [seller.md](seller.md): verhaal over de verkoper\n"
            . "- [agent.json](agent.json): tone en regels voor AI\n"
            . "- [discovery.json](discovery.json): keywords en categorieën\n"
            . "- [manifest.json](manifest.json): container-metadata\n";

        mkdir($tmpDir . '/assets', 0755, true);

        $this->writeJson($tmpDir . '/manifest.json', $manifest);
        $this->writeJson($tmpDir . '/products.json', $productsPayload);
        $this->writeJson($tmpDir . '/agent.json', $generated['agent_config']);
        $this->writeJson($tmpDir . '/discovery.json', $generated['discovery']);
        $this->writeJson($tmpDir . '/ai-container.json', $aiContainer);
        file_put_contents($tmpDir . '/seller.md', $generated['seller_md']);
        file_put_contents($tmpDir . '/llms.txt', $llmsTxt);
    }

    private function writeJson(string $path, mixed $data): void
    {
        file_put_contents(
            $path,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private function makeDir(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
            throw new GenerationFailedException("Kan map niet aanmaken: {$path}", 'writing');
        }
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }
        rmdir($dir);
    }
}
