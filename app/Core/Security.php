<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Centrale security-laag: forceert productie-defaults, stript framework-headers,
 * zet security headers, en biedt simpele file-based rate limiting voor publieke endpoints.
 */
final class Security
{
    /**
     * Forceer productie-veilige defaults in productie ongeacht .env.
     * Voorkom dat APP_DEBUG=true per ongeluk live staat.
     */
    public static function bootstrap(array $config): array
    {
        $isProd = ($config['env'] ?? 'local') === 'production';

        if ($isProd) {
            $config['debug'] = false;
            error_reporting(E_ERROR);
            ini_set('display_errors', '0');
            ini_set('display_startup_errors', '0');
        }

        // Lekt PHP-versie naar response headers — uit.
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
            ini_set('expose_php', '0');
        }

        return $config;
    }

    /**
     * HTML responses krijgen een strakke set defensieve headers.
     * CSP staat Tailwind/Alpine via CDN toe en Google Fonts; geen unsafe-eval.
     */
    public static function applyHtmlHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        // SAMEORIGIN: de bestanden-pagina toont eigen container-files in <iframe>.
        // Cross-domain framing blijft geblokkeerd via frame-ancestors.
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        // We gebruiken de @alpinejs/csp build die zonder dynamic eval werkt — alle directives
        // bevatten alleen property/method references. Daarom is 'unsafe-eval' niet nodig.
        // 'unsafe-inline' blijft minimaal nodig voor Tailwind's runtime config (<script>tailwind.config=...</script>).
        header(
            "Content-Security-Policy: "
            . "default-src 'self'; "
            . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.tailwindcss.com; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data:; "
            . "connect-src 'self'; "
            . "frame-src 'self'; "
            . "frame-ancestors 'self'; "
            . "base-uri 'self'; "
            . "form-action 'self'; "
            . "object-src 'none'"
        );
    }

    /**
     * Rate limiting via een sliding window in een tekstbestand per (bucket, ip).
     * Werkt op shared hosting zonder Redis/APCu. Niet militair-stevig, maar voldoende
     * om geld-blubbenden bot-aanvallen op de Anthropic API te dempen.
     *
     * @return bool true als request mag, false als gelimiteerd
     */
    public static function checkRateLimit(string $bucket, int $maxPerWindow, int $windowSeconds, string $stateDir): bool
    {
        $ip = self::clientIp();
        $safeBucket = preg_replace('/[^a-z0-9_-]/i', '', $bucket) ?: 'default';
        $hash = hash('sha256', $ip);
        $file = rtrim($stateDir, '/') . "/rl-{$safeBucket}-{$hash}.json";

        if (!is_dir($stateDir)) {
            @mkdir($stateDir, 0775, true);
        }

        $now = time();
        $cutoff = $now - $windowSeconds;
        $hits = [];

        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            // Falen open: liever doorgaan dan demo blokkeren door FS-issue.
            return true;
        }

        try {
            flock($fp, LOCK_EX);
            $contents = stream_get_contents($fp);
            if (is_string($contents) && $contents !== '') {
                $decoded = json_decode($contents, true);
                if (is_array($decoded)) {
                    $hits = array_filter($decoded, fn($t) => is_int($t) && $t >= $cutoff);
                }
            }

            if (count($hits) >= $maxPerWindow) {
                return false;
            }

            $hits[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode(array_values($hits)));
            return true;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * Schrijft een Retry-After header en geeft een nette JSON of HTML 429 response.
     */
    public static function rejectRateLimited(int $windowSeconds, bool $asJson = false): void
    {
        http_response_code(429);
        header("Retry-After: {$windowSeconds}");
        header('Content-Type: ' . ($asJson ? 'application/json' : 'text/html') . '; charset=utf-8');
        if ($asJson) {
            echo json_encode(['error' => 'Te veel verzoeken — probeer over een minuut opnieuw.']);
        } else {
            echo '<h1>429 — Te veel verzoeken</h1><p>Probeer over een minuut opnieuw.</p>';
        }
    }

    /**
     * Beste poging tot client-IP detectie. Op shared hosting achter een proxy zal REMOTE_ADDR
     * het juiste adres zijn — TransIP plaatst geen forwarding-header. We trusten daarom NIET
     * automatisch X-Forwarded-For (kan gespoofed worden door de client).
     */
    private static function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
