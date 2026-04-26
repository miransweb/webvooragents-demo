<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    private static string $basePath = '';

    public static function configure(string $basePath): void
    {
        self::$basePath = rtrim($basePath, '/');
    }

    public static function render(string $template, array $data = []): string
    {
        $path = self::$basePath . '/' . $template . '.php';

        if (!is_file($path)) {
            throw new \RuntimeException("View not found: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $path;
        return (string) ob_get_clean();
    }

    public static function renderWithLayout(string $template, array $data = [], string $layout = 'layout'): string
    {
        $content = self::render($template, $data);
        return self::render($layout, array_merge($data, ['content' => $content]));
    }

    public static function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
