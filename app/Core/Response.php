<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Security;

final class Response
{
    public static function html(string $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        Security::applyHtmlHeaders();
        echo $body;
    }

    public static function json(mixed $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function redirect(string $url, int $status = 302): void
    {
        http_response_code($status);
        header("Location: {$url}");
    }

    public static function notFound(string $message = 'Niet gevonden'): void
    {
        self::html("<h1>404 — {$message}</h1>", 404);
    }

    public static function error(string $message, int $status = 500): void
    {
        self::html("<h1>{$status} — {$message}</h1>", $status);
    }

    public static function beginStream(): void
    {
        // SSE-handlers kunnen Anthropic-calls bevatten die >30s duren — geef PHP de ruimte.
        @set_time_limit(0);
        ignore_user_abort(true);

        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        @ob_implicit_flush(true);

        header('Content-Type: text/event-stream; charset=utf-8');
        // no-transform vraagt tussenpassages (proxies, LiteSpeed, Varnish) om de respons
        // niet te bufferen of compressen — anders zien clients pas alles aan het einde.
        header('Cache-Control: no-cache, no-store, no-transform, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        header('Content-Encoding: identity');

        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1');
            @apache_setenv('dont-vary', '1');
        }
        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', '0');
        @ini_set('implicit_flush', '1');

        // Shared hosting (Apache + LiteSpeed/Varnish) kan tot ~16KB bufferen voordat
        // het de eerste byte naar de client doorzet. We sturen een grote SSE-comment
        // die alle bufferniveaus voorbij dwingt zodat events real-time aankomen.
        echo ":" . str_repeat(' ', 16384) . "\n\n";
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }

    public static function writeEvent(string $event, array|string $data): void
    {
        $payload = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);
        echo "event: {$event}\n";
        echo "data: {$payload}\n\n";

        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }

    public static function closeStream(): void
    {
        self::writeEvent('close', ['status' => 'done']);
    }
}
