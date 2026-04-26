<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class Price extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Prijs-element — AI zet GEEN prijs hier; PHP haalt hem live uit products.json.',
            'properties' => [
                'product_id' => ['type' => 'string'],
                'size' => ['type' => 'string', 'enum' => ['sm', 'md', 'lg']],
            ],
            'required' => ['product_id'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $productId = (string) ($props['product_id'] ?? '');
        $product = $container->getProduct($productId);

        if ($product === null) {
            return '<!-- price: unknown product_id -->';
        }

        $sizeClass = match ((string) ($props['size'] ?? 'md')) {
            'sm' => 'text-base',
            'lg' => 'text-2xl',
            default => 'text-lg',
        };

        $price = self::e($product->formattedPrice());

        return "<span class=\"font-medium text-wood-800 {$sizeClass}\">{$price}</span>";
    }
}
