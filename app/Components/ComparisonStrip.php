<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class ComparisonStrip extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => '2-3 producten naast elkaar met differentiator-callouts.',
            'properties' => [
                'items' => [
                    'type' => 'array',
                    'minItems' => 2,
                    'maxItems' => 3,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'product_id' => ['type' => 'string'],
                            'callout' => ['type' => 'string', 'description' => 'Korte differentiator (max 6 woorden).'],
                        ],
                        'required' => ['product_id'],
                    ],
                ],
                'heading' => ['type' => 'string'],
            ],
            'required' => ['items'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $items = is_array($props['items'] ?? null) ? $props['items'] : [];
        $heading = self::e($props['heading'] ?? '');
        $display = $theme['display_font'] ?? 'editorial';

        $cards = '';
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $product = $container->getProduct((string) ($item['product_id'] ?? ''));
            if ($product === null) continue;

            $callout = self::e($item['callout'] ?? '');
            $calloutHtml = $callout !== ''
                ? "<div class=\"text-xs uppercase tracking-wider text-wood-600 mb-2\">{$callout}</div>"
                : '';

            $name = self::e($product->name);
            $price = self::e($product->formattedPrice());
            $material = self::e($product->material);
            $image = self::e($container->productImageUrl($product));

            $cards .= <<<HTML
<div class="flex-1 bg-white border border-stone-200 rounded-xl overflow-hidden">
    <div class="aspect-[1/1] bg-wood-50">
        <img src="{$image}" alt="{$name}" class="w-full h-full object-cover">
    </div>
    <div class="p-4">
        {$calloutHtml}
        <h4 class="font-serif text-lg text-stone-900">{$name}</h4>
        <p class="text-xs text-stone-500 mb-2">{$material}</p>
        <p class="text-sm font-medium text-wood-800">{$price}</p>
    </div>
</div>
HTML;
        }

        if ($cards === '') {
            return '<!-- comparison_strip: no valid items -->';
        }

        $headingHtml = $heading !== ''
            ? "<h3 class=\"font-{$display} text-2xl text-stone-900 mb-6\">{$heading}</h3>"
            : '';

        return <<<HTML
<section class="my-12">
    {$headingHtml}
    <div class="flex flex-col md:flex-row gap-4">
        {$cards}
    </div>
</section>
HTML;
    }
}
