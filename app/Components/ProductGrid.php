<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class ProductGrid extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Grid van product cards. Alleen product_ids; PHP haalt data live.',
            'properties' => [
                'columns' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 4],
                'items' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'product_id' => ['type' => 'string'],
                            'emphasis' => ['type' => 'string', 'enum' => ['default', 'featured']],
                        ],
                        'required' => ['product_id'],
                    ],
                ],
            ],
            'required' => ['items'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $columns = max(1, min(4, (int) ($props['columns'] ?? 3)));
        $items = is_array($props['items'] ?? null) ? $props['items'] : [];

        $gridClass = match ($columns) {
            1 => 'grid gap-6',
            2 => 'grid md:grid-cols-2 gap-6',
            4 => 'grid sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6',
            default => 'grid md:grid-cols-2 lg:grid-cols-3 gap-6',
        };

        $rendered = '';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $rendered .= ProductCard::render($item, $container, $theme);
        }

        if ($rendered === '') {
            return '<!-- product_grid: no valid items -->';
        }

        return "<div class=\"{$gridClass}\">{$rendered}</div>";
    }
}
