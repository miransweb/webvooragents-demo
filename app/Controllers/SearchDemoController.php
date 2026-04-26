<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\View;
use App\Services\AnthropicClient;
use App\Services\ContainerReader;
use App\Services\Dto\Container;
use App\Services\Exceptions\AnthropicException;
use App\Services\Exceptions\ContainerNotFoundException;
use App\Services\PageRenderer;
use App\Services\ThemeResolver;

final class SearchDemoController
{
    public function show(Request $request, array $params): void
    {
        $containerSlug = (string) $request->input('container', 'houtwerk-amsterdam');

        if (!preg_match('/^[a-z0-9-]+$/', $containerSlug)) {
            Response::error('Ongeldige container-slug', 400);
            return;
        }

        Response::html(View::renderWithLayout('demo/search', [
            'title' => 'Zoek-demo — WebVoorAgents',
            'container_slug' => $containerSlug,
            'suggestions' => [
                'eiken eettafels onder €1000',
                'kleine ladekasten',
                'walnoot',
                'iets voor in de keuken',
                'wat heb je direct leverbaar?',
            ],
        ]));
    }

    public function stream(Request $request, array $params): void
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';

        // Rate limit voor de stream wordt VOOR de SSE-headers gecheckt — anders kunnen we
        // geen 429 meer schrijven en gaat de browser denken dat het werkt.
        $rl = $config['rate_limit']['search'];
        if (!Security::checkRateLimit('search', $rl['max'], $rl['window'], $config['rate_limit']['state_dir'])) {
            Security::rejectRateLimited($rl['window'], asJson: true);
            return;
        }

        Response::beginStream();

        try {
            $containerSlug = (string) $request->input('container', '');
            $query = trim((string) $request->input('query', ''));

            if (!preg_match('/^[a-z0-9-]+$/', $containerSlug)) {
                Response::writeEvent('error', ['message' => 'Ongeldige container']);
                return;
            }

            if ($query === '') {
                Response::writeEvent('error', ['message' => 'Lege zoekopdracht']);
                return;
            }

            // Korte cap (200 chars) voorkomt grote prompt-injection payloads en houdt
            // de tool-call snel + voorspelbaar in kosten.
            if (mb_strlen($query) > 200) {
                Response::writeEvent('error', ['message' => 'Zoekopdracht te lang (max 200 tekens)']);
                return;
            }

            // Filter een paar veelvoorkomende prompt-injection patterns. Niet militair-stevig
            // (LLM-input is altijd untrusted), maar reduceert triviale aanvallen.
            if (preg_match('/(ignore (all )?previous|system prompt|disregard|override.*instruction)/i', $query)) {
                Response::writeEvent('error', ['message' => 'Zoekopdracht bevat ongeldige instructies.']);
                return;
            }

            $reader = new ContainerReader($config['storage']['containers']);

            try {
                $container = $reader->load($containerSlug);
            } catch (ContainerNotFoundException) {
                Response::writeEvent('error', ['message' => 'Container bestaat niet']);
                return;
            }

            // Search gebruikt haiku — kiest layout/blokken, geen diep redeneren nodig.
            $anthropic = new AnthropicClient(
                apiKey: (string) $config['anthropic']['api_key'],
                model: (string) ($config['anthropic']['search_model'] ?? $config['anthropic']['model']),
                baseUrl: (string) $config['anthropic']['base_url'],
                timeoutSeconds: (int) $config['anthropic']['timeout'],
                apiVersion: (string) $config['anthropic']['version'],
            );

            $themeResolver = new ThemeResolver();
            $renderer = new PageRenderer($themeResolver);

            // Beide reasoning-regels vóór de Claude-call: anders staan ze pas zichtbaar
            // op het moment dat de page-render al begint, en zien bezoekers ze niet.
            Response::writeEvent('reasoning', ['text' => 'Aan het zoeken in de container…']);
            Response::writeEvent('reasoning', ['text' => 'Visuele laag opbouwen voor je vraag…']);

            $tree = $this->callClaude($anthropic, $container, $themeResolver, $query);

            $renderer->renderStreaming($tree, $container, function (string $html): void {
                Response::writeEvent('html', ['html' => $html]);
            });
        } catch (AnthropicException $e) {
            Response::writeEvent('error', ['message' => 'AI-fout: ' . $e->getMessage()]);
        } catch (\Throwable $e) {
            Response::writeEvent('error', ['message' => $e->getMessage()]);
        } finally {
            Response::closeStream();
        }
    }

    private function callClaude(
        AnthropicClient $anthropic,
        Container $container,
        ThemeResolver $themeResolver,
        string $query
    ): array {
        $blockSchemas = PageRenderer::allBlockSchemas();
        $themeAllowlist = $themeResolver->allowlist();

        $toolSchema = [
            'name' => 'emit_page',
            'description' => 'Emit a page as a typed block-tree. Do NOT emit HTML. Do NOT set prices in the tree — PHP binds live data from products.json.',
            'input_schema' => [
                'type' => 'object',
                'required' => ['theme', 'blocks'],
                'properties' => [
                    'theme' => [
                        'type' => 'object',
                        'properties' => [
                            'typography_pair' => [
                                'type' => 'string',
                                'enum' => $themeAllowlist['typography_pair'],
                            ],
                            'accent_color' => [
                                'type' => 'string',
                                'enum' => $themeAllowlist['accent_color'],
                            ],
                            'layout_personality' => [
                                'type' => 'string',
                                'enum' => $themeAllowlist['layout_personality'],
                                'description' => 'Kies obv zoekintent: editorial (narrative), product (filter), portfolio (visueel), classifieds (scan).',
                            ],
                            'spacing_rhythm' => [
                                'type' => 'string',
                                'enum' => $themeAllowlist['spacing_rhythm'],
                            ],
                        ],
                    ],
                    'blocks' => [
                        'type' => 'array',
                        'minItems' => 1,
                        'maxItems' => 12,
                        'items' => [
                            'type' => 'object',
                            'required' => ['type', 'props'],
                            'properties' => [
                                'type' => [
                                    'type' => 'string',
                                    'enum' => array_keys($blockSchemas),
                                ],
                                'props' => ['type' => 'object'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        // Slank product-index voor Claude: alleen de velden die nodig zijn om
        // tussen producten TE KIEZEN. De Component-renderers halen full details
        // (description, dimensions, keywords) zelf uit products.json via product_id.
        $productIndex = array_map(
            fn($p) => [
                'id'              => $p->id,
                'name'            => $p->name,
                'category'        => $p->category,
                'material'        => $p->material,
                'price'           => $p->price,
                'in_stock'        => $p->inStock,
                'lead_time_weeks' => $p->leadTimeWeeks ?? null,
            ],
            $container->products
        );
        $productsJson = json_encode($productIndex, JSON_UNESCAPED_UNICODE);

        // Compacte agent-context: alleen tone + don't-rules. style_examples en
        // recommended_questions zijn niet nodig voor een page-build.
        $agentCompact = [
            'tone'   => $container->agent['tone']   ?? null,
            'do_not' => $container->agent['do_not'] ?? null,
        ];
        $agentJson = json_encode($agentCompact, JSON_UNESCAPED_UNICODE);

        // Seller-frontmatter (gestructureerd) is voor Claude voldoende — de body
        // is voor mensen, niet voor layout-keuzes. Dit voorkomt dat de hele seller-tekst
        // mee gaat in elke search-call.
        $sellerName = $container->seller->name !== '' ? $container->seller->name : $container->name;
        $sellerFacts = json_encode($container->seller->frontmatter, JSON_UNESCAPED_UNICODE);

        $system = "Je bent een visual layout designer voor WebVoorAgents containers. "
            . "Kies blokken + volgorde + props. Verzin niks. "
            . "Gebruik ALLEEN product_ids uit de meegestuurde lijst. "
            . "Elk product_id mag MAXIMAAL ÉÉN KEER in de hele blok-tree voorkomen — "
            . "geen herhaling tussen product_grid, product_card, split_feature en comparison_strip. "
            . "Voor maker_quote-attributie: exact de naam uit seller. "
            . "Roept exact één tool aan: emit_page.";

        $userMsg = "Vraag: \"{$query}\"\n\n"
            . "Maker: {$sellerName}\n"
            . "Seller-feiten: {$sellerFacts}\n\n"
            . "Producten ({$container->productCount()}):\n{$productsJson}\n\n"
            . "Tone: {$agentJson}\n\n"
            . "Beschikbare blokken: " . implode(', ', array_keys($blockSchemas)) . "\n"
            . "Theme-keuzes: " . json_encode($themeAllowlist, JSON_UNESCAPED_UNICODE) . "\n\n"
            . "Bouw 3-6 blokken die de vraag beantwoorden. "
            . "Geen hero (die is voor homepage). Eindig met maker_quote of story_block. "
            . "Als geen product matcht: section_header + story_block (eerlijk: niet beschikbaar) + comparison_strip met alternatieven.";

        return $anthropic->toolCall(
            messages: [
                ['role' => 'user', 'content' => $userMsg],
            ],
            toolSchema: $toolSchema,
            extraOpts: [
                'system' => $system,
                'max_tokens' => 4096,
            ],
        );
    }
}
