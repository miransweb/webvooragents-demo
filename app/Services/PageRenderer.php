<?php

declare(strict_types=1);

namespace App\Services;

use App\Components\ComparisonStrip;
use App\Components\Hero;
use App\Components\MakerQuote;
use App\Components\Price;
use App\Components\ProductCard;
use App\Components\ProductGrid;
use App\Components\SectionHeader;
use App\Components\SplitFeature;
use App\Components\StoryBlock;
use App\Services\Dto\Container;

/**
 * PageRenderer: vertaalt een AI-gegenereerde componenttree naar Tailwind HTML.
 * Live data-binding: components krijgen product_ids, renderen zelf met verse data uit Container.
 * Onbekende block-types → silently skip met HTML-comment.
 */
final class PageRenderer
{
    private const BLOCK_MAP = [
        'hero' => Hero::class,
        'section_header' => SectionHeader::class,
        'story' => StoryBlock::class,
        'story_block' => StoryBlock::class,
        'product_card' => ProductCard::class,
        'product_grid' => ProductGrid::class,
        'price' => Price::class,
        'split_feature' => SplitFeature::class,
        'comparison_strip' => ComparisonStrip::class,
        'maker_quote' => MakerQuote::class,
    ];

    public function __construct(private readonly ThemeResolver $themeResolver)
    {
    }

    /**
     * @param array{theme?: array<string, mixed>, blocks?: array<int, array{type: string, props?: array}>} $tree
     */
    public function render(array $tree, Container $container): string
    {
        $theme = $this->themeResolver->resolve($tree['theme'] ?? []);
        $blocks = is_array($tree['blocks'] ?? null) ? $tree['blocks'] : [];

        $html = '';
        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $html .= $this->renderBlock($block, $container, $theme);
        }

        return "<div class=\"page page-{$theme['layout_personality']}\">{$html}</div>";
    }

    /**
     * Stream-render: geeft per block een string terug via callback.
     * Nuttig voor SSE-streaming van partiële HTML.
     *
     * @param array{theme?: array<string, mixed>, blocks?: array<int, array>} $tree
     * @param callable(string): void $onBlock
     */
    public function renderStreaming(array $tree, Container $container, callable $onBlock): void
    {
        $theme = $this->themeResolver->resolve($tree['theme'] ?? []);
        $blocks = is_array($tree['blocks'] ?? null) ? $tree['blocks'] : [];

        foreach ($blocks as $block) {
            if (!is_array($block)) continue;
            $html = $this->renderBlock($block, $container, $theme);
            if ($html !== '') {
                $onBlock($html);
            }
        }
    }

    private function renderBlock(array $block, Container $container, array $theme): string
    {
        $type = (string) ($block['type'] ?? '');
        $klass = self::BLOCK_MAP[$type] ?? null;

        if ($klass === null) {
            return "<!-- unknown block type: " . htmlspecialchars($type, ENT_QUOTES) . " -->";
        }

        try {
            $props = is_array($block['props'] ?? null) ? $block['props'] : [];
            return $klass::render($props, $container, $theme);
        } catch (\Throwable $e) {
            // Fail-safe: één kapot blok breekt de pagina niet
            return "<!-- render-error in {$type}: " . htmlspecialchars($e->getMessage(), ENT_QUOTES) . " -->";
        }
    }

    /**
     * @return array<string, array<string, mixed>> schemas van alle blocks — voor Claude-prompt
     */
    public static function allBlockSchemas(): array
    {
        $result = [];
        foreach (self::BLOCK_MAP as $type => $klass) {
            $result[$type] = $klass::schema();
        }
        return $result;
    }
}
