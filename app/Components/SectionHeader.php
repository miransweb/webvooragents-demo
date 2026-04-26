<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class SectionHeader extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Sectiekop voor een blok met producten of verhaal.',
            'properties' => [
                'text' => ['type' => 'string'],
                'eyebrow' => ['type' => 'string', 'description' => 'Korte kicker-tekst in uppercase-letters boven de kop.'],
            ],
            'required' => ['text'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $text = self::e($props['text'] ?? '');
        $eyebrow = self::e($props['eyebrow'] ?? '');
        $display = $theme['display_font'] ?? 'editorial';

        $eyebrowHtml = $eyebrow !== ''
            ? "<p class=\"text-xs uppercase tracking-[0.2em] text-wood-500 mb-2\">{$eyebrow}</p>"
            : '';

        return <<<HTML
<div class="mt-12 mb-6">
    {$eyebrowHtml}
    <h2 class="font-{$display} text-3xl md:text-4xl text-stone-900">
        {$text}
    </h2>
</div>
HTML;
    }
}
