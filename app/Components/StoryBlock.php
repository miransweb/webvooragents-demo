<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

final class StoryBlock extends Component
{
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Verhalend blok met korte Markdown-tekst.',
            'properties' => [
                'heading' => ['type' => 'string'],
                'body_md' => ['type' => 'string', 'description' => 'Korte Markdown. Geen HTML.'],
            ],
            'required' => ['body_md'],
        ];
    }

    public static function render(array $props, Container $container, array $theme): string
    {
        $heading = self::e($props['heading'] ?? '');
        $body = self::md((string) ($props['body_md'] ?? ''));
        $display = $theme['display_font'] ?? 'serif';

        $headingHtml = $heading !== ''
            ? "<h3 class=\"font-{$display} text-2xl text-stone-900 mb-4\">{$heading}</h3>"
            : '';

        return <<<HTML
<section class="my-10 max-w-2xl">
    {$headingHtml}
    <div class="font-serif text-lg text-stone-700 leading-relaxed space-y-4 prose-editorial">
        {$body}
    </div>
</section>
HTML;
    }
}
