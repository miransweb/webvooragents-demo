<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\View;
use App\Services\AnthropicClient;
use App\Services\ContainerReader;
use App\Services\Exceptions\AnthropicException;
use App\Services\Exceptions\ContainerNotFoundException;

final class ContainerController
{
    private ContainerReader $reader;

    public function __construct()
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $this->reader = new ContainerReader($config['storage']['containers']);
    }

    public function show(Request $request, array $params): void
    {
        try {
            $container = $this->reader->load($params['slug']);
        } catch (ContainerNotFoundException) {
            Response::notFound('Container bestaat niet');
            return;
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 400);
            return;
        }

        // Demo-uploads bevatten alleen tekst-bestanden — foto's komen uit de seed.
        // Wijs de asset-bron daarheen zodat product-images en hero correct laden.
        $this->wireSeedAssetsForDemo($container);

        Response::html(View::renderWithLayout('container/show', [
            'title' => $container->name,
            'container' => $container,
            'preview_mode' => str_starts_with($container->slug, 'demo-'),
        ]));
    }

    private function wireSeedAssetsForDemo(\App\Services\Dto\Container $container): void
    {
        if (!str_starts_with($container->slug, 'demo-')) {
            return;
        }
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $seedSlug = 'houtwerk-amsterdam';
        $seedPath = $config['storage']['containers'] . '/' . $seedSlug;
        if (is_dir($seedPath)) {
            $container->setAssetSource($seedSlug, $seedPath);
        }
    }

    /**
     * Preview-route die de "laatst geüploade" demo-container toont met SEED-assets.
     * Zo ziet de bezoeker zijn aangepaste blurb terug in de seller-tekst, terwijl de
     * vooraf gecureerde productfoto's beschikbaar blijven. Als geen demo-upload bestaat
     * (of die is door de janitor opgeruimd), valt het terug op de pure seed-container.
     */
    public function preview(Request $request, array $params): void
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $storagePath = $config['storage']['containers'];
        $seedSlug = 'houtwerk-amsterdam';

        $latestSlug = $this->readLatestDemoSlug($storagePath);

        try {
            // Probeer eerst de demo te laden; bij elke read-fout val terug op de seed.
            $container = ($latestSlug !== null && $this->reader->exists($latestSlug))
                ? $this->reader->load($latestSlug)
                : $this->reader->load($seedSlug);
        } catch (\Throwable) {
            try {
                $container = $this->reader->load($seedSlug);
            } catch (\Throwable $e) {
                Response::error('Kon preview-container niet laden: ' . $e->getMessage());
                return;
            }
        }

        // Wijs assets altijd naar de seed (de vooraf gecureerde foto's). Als we al
        // op de seed staan is dit een no-op want self-referentie.
        if ($container->slug !== $seedSlug && $this->reader->exists($seedSlug)) {
            $container->setAssetSource($seedSlug, $storagePath . '/' . $seedSlug);
        }

        Response::html(View::renderWithLayout('container/show', [
            'title' => $container->name,
            'container' => $container,
            'preview_mode' => $container->slug !== $seedSlug,
        ]));
    }

    private function readLatestDemoSlug(string $storagePath): ?string
    {
        $pointer = $storagePath . '/.latest-demo';
        if (!is_file($pointer)) {
            return null;
        }
        $slug = trim((string) file_get_contents($pointer));
        if ($slug === '' || !preg_match('/^demo-[a-f0-9]+$/', $slug)) {
            return null;
        }
        return $slug;
    }

    public function files(Request $request, array $params): void
    {
        try {
            $container = $this->reader->load($params['slug']);
            $files = $this->reader->listFiles($params['slug']);
        } catch (ContainerNotFoundException) {
            Response::notFound('Container bestaat niet');
            return;
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 400);
            return;
        }

        $this->wireSeedAssetsForDemo($container);

        Response::html(View::renderWithLayout('container/bestanden', [
            'title' => $container->name . ' — containerbestanden',
            'container' => $container,
            'files' => $files,
        ]));
    }

    /**
     * Streamt een nieuwe seller.md generatie via Claude SSE — voor "live demo" knop op de show-pagina.
     * Frontend leest text-deltas en toont ze letter-voor-letter.
     * Producten/structuur blijven onaangeroerd; alleen seller.md wordt herschreven.
     */
    public function regenerateSeller(Request $request, array $params): void
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';

        $rl = $config['rate_limit']['regenerate'];
        if (!Security::checkRateLimit('regenerate', $rl['max'], $rl['window'], $config['rate_limit']['state_dir'])) {
            Security::rejectRateLimited($rl['window'], asJson: true);
            return;
        }

        // Allowlist: alleen seed-slugs mogen geregenereerd worden. Demo-* containers
        // blijven ephemeral en worden niet door bezoekers herschreven.
        $allowed = $config['demo']['regenerate_allowed_slugs'] ?? [];
        if (!in_array($params['slug'] ?? '', $allowed, true)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Deze container is read-only.']);
            return;
        }

        Response::beginStream();

        try {
            $container = $this->reader->load($params['slug']);

            $body = json_decode((string) file_get_contents('php://input'), true) ?: [];
            $blurb = trim((string) ($body['blurb'] ?? ''));
            if (mb_strlen($blurb) < 30) {
                Response::writeEvent('error', ['message' => 'Blurb te kort (minimaal 30 tekens).']);
                return;
            }
            if (mb_strlen($blurb) > 2000) {
                Response::writeEvent('error', ['message' => 'Blurb te lang.']);
                return;
            }
            // Filter triviale prompt-injection patterns (zie SearchDemo voor toelichting).
            if (preg_match('/(ignore (all )?previous|system prompt|disregard|override.*instruction)/i', $blurb)) {
                Response::writeEvent('error', ['message' => 'Blurb bevat ongeldige instructies.']);
                return;
            }

            $anthropic = new AnthropicClient(
                apiKey: (string) $config['anthropic']['api_key'],
                model: (string) $config['anthropic']['model'],
                baseUrl: (string) $config['anthropic']['base_url'],
                timeoutSeconds: (int) $config['anthropic']['timeout'],
                apiVersion: (string) $config['anthropic']['version'],
            );

            // Productcontext zodat Claude observaties kan doen vanuit de catalogus —
            // maar zonder feiten te verzinnen die buiten blurb of producten vallen.
            $productSummary = array_map(
                fn($p) => [
                    'category' => $p->category,
                    'name' => $p->name,
                    'material' => $p->material,
                    'price' => $p->price,
                    'lead_time_weeks' => $p->leadTimeWeeks ?? null,
                ],
                $container->products
            );

            $system = "Je schrijft een seller.md voor WebVoorAgents. "
                . "Output: pure markdown met YAML-frontmatter, NIETS anders. Geen ``` codefences eromheen, "
                . "geen toelichting voor of na.\n\n"
                . "FRONTMATTER VEREISTEN (verplichte sleutels, geen synoniemen):\n"
                . "- name: <bedrijfs-/makernaam uit de blurb>\n"
                . "- region: <plaats/regio uit de blurb>\n"
                . "Andere optionele velden mogen, mits direct uit blurb of producten herleidbaar.\n\n"
                . "STRIKTE FEITELIJKHEID:\n"
                . "1. Verzin geen feiten die niet in de blurb of productdata staan. "
                . "Geen jaartallen, locaties, certificeringen of klanten zonder bron.\n"
                . "2. Frontmatter mag alleen velden bevatten die direct herleidbaar zijn.\n"
                . "3. Liever kort en eerlijk dan rijk en deels gefabriceerd.\n"
                . "4. Mag herformuleren, structureren met h2/h3-secties, en materiaal-/levertijd-observaties "
                . "uit de productdata afleiden — maar niets toevoegen wat niet in beide bronnen staat.";

            $userMsg = "Verkoper-blurb (primaire bron):\n\n---\n{$blurb}\n---\n\n"
                . "Productcatalogus (secundaire bron, voor observaties over materiaal/prijsrange/levertijd):\n\n"
                . json_encode($productSummary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n"
                . "Schrijf een seller.md in nette Nederlandse vocative tone. "
                . "Begin met YAML-frontmatter (---), dan een H1, dan 3-5 secties.";

            // Accumuleer chunks zodat we na done de complete markdown naar disk kunnen schrijven.
            $accumulated = '';

            $anthropic->stream(
                messages: [['role' => 'user', 'content' => $userMsg]],
                opts: [
                    'system' => $system,
                    'max_tokens' => 2048,
                ],
                onEvent: function (string $eventName, array $data) use (&$accumulated): void {
                    if ($eventName === 'content_block_delta') {
                        $delta = $data['delta'] ?? [];
                        if (($delta['type'] ?? '') === 'text_delta') {
                            $text = (string) ($delta['text'] ?? '');
                            if ($text !== '') {
                                $accumulated .= $text;
                                Response::writeEvent('chunk', ['text' => $text]);
                            }
                        }
                    } elseif ($eventName === 'message_stop') {
                        Response::writeEvent('done', []);
                    } elseif ($eventName === 'error') {
                        Response::writeEvent('error', [
                            'message' => $data['error']['message'] ?? 'Anthropic stream-error',
                        ]);
                    }
                },
            );

            // Persisteer de nieuwe seller.md zodat zoeken dezelfde tekst ziet als de UI.
            // Atomic write: schrijf naar tmp, dan rename. Faalt zwijgend op productie als
            // storage/containers/{slug}/ niet writable is — dus expliciet checken en melden.
            if (trim($accumulated) !== '') {
                $finalPath = $container->basePath . '/seller.md';
                $tmpPath = $finalPath . '.tmp';

                $bytesWritten = @file_put_contents($tmpPath, $accumulated);
                if ($bytesWritten === false) {
                    Response::writeEvent('error', [
                        'message' => 'Kon seller.md niet wegschrijven — controleer permissies op storage/containers/' . $container->slug,
                    ]);
                    return;
                }
                if (!@rename($tmpPath, $finalPath)) {
                    @unlink($tmpPath);
                    Response::writeEvent('error', [
                        'message' => 'Kon seller.md niet hernoemen naar definitieve locatie — atomic-write geblokkeerd.',
                    ]);
                    return;
                }
                // Wis PHP's stat-cache zodat ContainerReader op volgende request de
                // verse mtime/inhoud ziet — anders kan opcache realpath_cache de oude
                // versie blijven serveren tot de cache TTL verloopt.
                clearstatcache(true, $finalPath);
                Response::writeEvent('saved', ['path' => 'seller.md', 'bytes' => $bytesWritten]);
            }
        } catch (ContainerNotFoundException $e) {
            Response::writeEvent('error', ['message' => $e->getMessage()]);
        } catch (AnthropicException $e) {
            Response::writeEvent('error', ['message' => 'AI-fout: ' . $e->getMessage()]);
        } catch (\Throwable $e) {
            Response::writeEvent('error', ['message' => $e->getMessage()]);
        } finally {
            Response::closeStream();
        }
    }

    public function file(Request $request, array $params): void
    {
        try {
            $filename = $this->sanitizeFilename($params['file_path'] ?? '');
            $content = $this->reader->readFileContent($params['slug'], $filename);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 400);
            return;
        } catch (ContainerNotFoundException) {
            Response::notFound('Bestand niet gevonden');
            return;
        }

        $mime = $this->mimeFor($filename);

        http_response_code(200);
        header("Content-Type: {$mime}; charset=utf-8");
        header('X-Content-Type-Options: nosniff');
        echo $content;
    }

    private function sanitizeFilename(string $name): string
    {
        if (!preg_match('/^[a-z0-9._-]+(\/[a-z0-9._-]+)?$/i', $name)) {
            throw new \InvalidArgumentException('Ongeldige bestandsnaam');
        }
        return $name;
    }

    private function mimeFor(string $filename): string
    {
        return match (true) {
            str_ends_with($filename, '.json') => 'application/json',
            str_ends_with($filename, '.md') => 'text/markdown',
            str_ends_with($filename, '.txt') => 'text/plain',
            str_ends_with($filename, '.xlsx') => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            str_ends_with($filename, '.svg') => 'image/svg+xml',
            str_ends_with($filename, '.jpg'), str_ends_with($filename, '.jpeg') => 'image/jpeg',
            str_ends_with($filename, '.png') => 'image/png',
            default => 'application/octet-stream',
        };
    }
}
