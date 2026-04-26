<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class MakerQuote extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Full-bleed testimonial-achtig break. Haalt één zin uit agent.style_examples of seller.md.',
            'properties' => [
                'quote' => ['type' => 'string'],
                'attribution' => ['type' => 'string'],
            ],
            'required' => ['quote'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $quote = self::e((string) ($props['quote'] ?? ''));
        $attribution = self::e((string) ($props['attribution'] ?? $container->seller->name));
        $display = $theme['display_font'] ?? 'editorial';

        return <<<HTML
<section class="my-16 py-16 px-6 md:px-12 rounded-2xl bg-wood-50 border border-wood-200 text-center bg-wood-grain">
    <blockquote class="max-w-3xl mx-auto">
        <p class="font-{$display} text-2xl md:text-3xl text-stone-800 italic leading-relaxed mb-6">
            &ldquo; {$quote} &rdquo;
        </p>
        <cite class="text-sm uppercase tracking-[0.2em] text-wood-600 not-italic">
            — {$attribution}
        </cite>
    </blockquote>
</section>
HTML;
    }
}
