<?php

declare(strict_types=1);

namespace App\Components;

use App\Services\Dto\Container;

abstract class Component
{
    /**
     * JSON-schema fragment voor de component-prompt.
     * @return array<string, mixed>
     */
    abstract public static function schema(): array;

    /**
     * Rendert de component naar Tailwind HTML.
     * Alle string-data wordt intern door htmlspecialchars gehaald.
     *
     * @param array<string, mixed> $props
     * @param array<string, string> $theme resolved theme tokens
     */
    abstract public static function render(array $props, Container $container, array $theme): string;

    /**
     * XSS-safe escape helper, verplichte discipline per render.
     */
    protected static function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Markdown-body render met Parsedown in safe-mode.
     */
    protected static function md(string $markdown): string
    {
        $parser = new \Parsedown();
        $parser->setSafeMode(true);
        return $parser->text($markdown);
    }
}
