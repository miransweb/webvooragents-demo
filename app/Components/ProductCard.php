<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class ProductCard extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Productkaart — toont naam, foto, korte beschrijving, live-data prijs.',
            'properties' => [
                'product_id' => ['type' => 'string'],
                'emphasis' => ['type' => 'string', 'enum' => ['default', 'featured']],
            ],
            'required' => ['product_id'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $productId = (string) ($props['product_id'] ?? '');
        $product = $container->getProduct($productId);

        if ($product === null) {
            return '<!-- product_card: unknown product_id -->';
        }

        $featured = ($props['emphasis'] ?? '') === 'featured';
        $emphasis = $featured ? 'md:col-span-2 lg:col-span-2' : '';

        $image = self::e($container->productImageUrl($product));
        $name = self::e($product->name);
        $material = self::e($product->material);
        $description = self::e($product->description);
        $dimensions = self::e($product->dimensions ?? '');
        $price = self::e($product->formattedPrice());
        $leadTime = self::e($product->leadTimeLabel());
        $stockClass = $product->inStock ? 'text-wood-700' : 'text-amber-700';

        return <<<HTML
<article class="group bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-lg hover:border-wood-400 transition-all {$emphasis}">
    <div class="aspect-[4/3] overflow-hidden bg-wood-50">
        <img src="{$image}" alt="{$name}" class="w-full h-full object-cover">
    </div>
    <div class="p-5">
        <div class="flex items-baseline justify-between gap-2 mb-1">
            <h3 class="font-serif text-xl text-stone-900">{$name}</h3>
            <span class="font-medium text-wood-800 whitespace-nowrap">{$price}</span>
        </div>
        <p class="text-sm text-stone-500 mb-3">{$material}</p>
        <p class="text-sm text-stone-700 leading-relaxed mb-3">{$description}</p>
        <div class="flex items-center justify-between text-xs text-stone-500">
            <span>{$dimensions}</span>
            <span class="{$stockClass}">{$leadTime}</span>
        </div>
    </div>
</article>
HTML;
    }
}
