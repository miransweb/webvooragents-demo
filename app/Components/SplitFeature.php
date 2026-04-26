<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class SplitFeature extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Expressief blok: grote foto + narratief links/rechts, zonder grid.',
            'properties' => [
                'product_id' => ['type' => 'string'],
                'heading' => ['type' => 'string'],
                'body_md' => ['type' => 'string'],
                'image_side' => ['type' => 'string', 'enum' => ['left', 'right']],
            ],
            'required' => ['product_id', 'heading'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $productId = (string) ($props['product_id'] ?? '');
        $product = $container->getProduct($productId);
        if ($product === null) {
            return '<!-- split_feature: unknown product_id -->';
        }

        $heading = self::e($props['heading'] ?? $product->name);
        $body = self::md((string) ($props['body_md'] ?? $product->description));
        $imageSide = ($props['image_side'] ?? 'left') === 'right' ? 'md:flex-row-reverse' : 'md:flex-row';
        $display = $theme['display_font'] ?? 'editorial';

        $image = self::e($container->productImageUrl($product));
        $name = self::e($product->name);
        $price = self::e($product->formattedPrice());
        $leadTime = self::e($product->leadTimeLabel());

        return <<<HTML
<section class="my-16 flex flex-col {$imageSide} gap-8 items-stretch">
    <div class="md:w-1/2 aspect-[4/5] rounded-2xl overflow-hidden bg-wood-50">
        <img src="{$image}" alt="{$name}" class="w-full h-full object-cover">
    </div>
    <div class="md:w-1/2 flex flex-col justify-center">
        <h3 class="font-{$display} text-3xl md:text-4xl text-stone-900 mb-4 leading-tight">{$heading}</h3>
        <div class="font-serif text-lg text-stone-700 leading-relaxed space-y-4 mb-6 prose-editorial">
            {$body}
        </div>
        <div class="flex items-center gap-4 text-sm">
            <span class="font-medium text-wood-800 text-lg">{$price}</span>
            <span class="text-stone-500">·</span>
            <span class="text-stone-500">{$leadTime}</span>
        </div>
    </div>
</section>
HTML;
    }
}
