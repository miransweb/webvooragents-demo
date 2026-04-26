<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Vertaalt AI-gegenereerde `theme.*` tree-props naar concrete Tailwind class-tokens.
 * Werkt met een allowlist die de design-brief weerspiegelt (docs/design/houtwerk-brief.md).
 * Alleen waarden uit de allowlist worden gehonoreerd; andere vallen terug op defaults.
 */
final class ThemeResolver
{
    private const TYPOGRAPHY_PAIRS = [
        'instrument-serif-inter' => [
            'display_font' => 'editorial',
            'body_font' => 'sans',
        ],
        'fraunces-inter' => [
            'display_font' => 'serif',
            'body_font' => 'sans',
        ],
        'fraunces-fraunces' => [
            'display_font' => 'serif',
            'body_font' => 'serif',
        ],
    ];

    private const ACCENT_COLORS = ['wood-700', 'wood-800', 'amber-700'];

    private const LAYOUT_PERSONALITIES = ['editorial', 'product', 'portfolio', 'classifieds'];

    private const SPACING_RHYTHMS = [
        'compact' => ['section_py' => 'py-8', 'gap' => 'gap-4'],
        'ruim' => ['section_py' => 'py-16', 'gap' => 'gap-8'],
        'expressief' => ['section_py' => 'py-24', 'gap' => 'gap-12'],
    ];

    /**
     * @param array<string, mixed> $themeProps
     * @return array<string, string>
     */
    public function resolve(array $themeProps): array
    {
        $typographyKey = $this->pickAllowed(
            (string) ($themeProps['typography_pair'] ?? ''),
            array_keys(self::TYPOGRAPHY_PAIRS),
            'instrument-serif-inter'
        );

        $accent = $this->pickAllowed(
            (string) ($themeProps['accent_color'] ?? ''),
            self::ACCENT_COLORS,
            'wood-700'
        );

        $layout = $this->pickAllowed(
            (string) ($themeProps['layout_personality'] ?? ''),
            self::LAYOUT_PERSONALITIES,
            'editorial'
        );

        $spacingKey = $this->pickAllowed(
            (string) ($themeProps['spacing_rhythm'] ?? ''),
            array_keys(self::SPACING_RHYTHMS),
            'ruim'
        );

        $fonts = self::TYPOGRAPHY_PAIRS[$typographyKey];
        $spacing = self::SPACING_RHYTHMS[$spacingKey];

        return [
            'typography_pair' => $typographyKey,
            'display_font' => $fonts['display_font'],
            'body_font' => $fonts['body_font'],
            'accent_color' => $accent,
            'layout_personality' => $layout,
            'section_py' => $spacing['section_py'],
            'gap' => $spacing['gap'],
        ];
    }

    /**
     * @param list<string> $allowed
     */
    private function pickAllowed(string $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * @return array<string, array<string, mixed>>  allowlist-info voor de Claude-prompt
     */
    public function allowlist(): array
    {
        return [
            'typography_pair' => array_keys(self::TYPOGRAPHY_PAIRS),
            'accent_color' => self::ACCENT_COLORS,
            'layout_personality' => self::LAYOUT_PERSONALITIES,
            'spacing_rhythm' => array_keys(self::SPACING_RHYTHMS),
        ];
    }
}
