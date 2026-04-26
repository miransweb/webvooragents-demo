<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class Hero extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Grote hero-section bovenaan; editorial titel + korte subtitle.',
            'properties' => [
                'title' => ['type' => 'string'],
                'subtitle' => ['type' => 'string'],
                'image' => ['type' => 'string', 'description' => 'Relatief asset-pad of laat leeg voor placeholder.'],
            ],
            'required' => ['title'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $title = self::e($props['title'] ?? '');
        $subtitle = self::e($props['subtitle'] ?? '');
        $imageRaw = (string) ($props['image'] ?? 'assets/hero.jpg');
        $image = self::e($container->assetUrl($imageRaw));

        $displayFont = $theme['display_font'] ?? 'editorial';

        return <<<HTML
<section class="relative h-[440px] md:h-[560px] rounded-2xl overflow-hidden mb-12 border border-stone-200">
    <img src="{$image}" alt="" class="absolute inset-0 w-full h-full object-cover">
    <div class="absolute inset-0 bg-gradient-to-t from-stone-900/80 via-stone-900/40 to-transparent"></div>
    <div class="relative z-10 h-full flex items-end">
        <div class="p-8 md:p-12 max-w-2xl">
            <h1 class="font-{$displayFont} text-4xl md:text-6xl text-white leading-[1.05] tracking-tight mb-3">
                {$title}
            </h1>
            <p class="font-serif text-lg md:text-xl text-stone-100 leading-relaxed">
                {$subtitle}
            </p>
        </div>
    </div>
</section>
HTML;
    }
}
