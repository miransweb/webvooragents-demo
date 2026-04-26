<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::bool('APP_DEBUG', true),
    'url' => Env::get('APP_URL', 'http://localhost:8000'),

    'storage' => [
        'containers' => dirname(__DIR__) . '/storage/containers',
        'seeds' => dirname(__DIR__) . '/storage/seeds',
    ],

    'anthropic' => [
        'api_key' => Env::get('ANTHROPIC_API_KEY'),
        // Default voor zwaardere container-generatie en seller-regeneratie (rijke tekst).
        'model' => Env::get('ANTHROPIC_MODEL', 'claude-sonnet-4-6'),
        // Haiku is veel sneller en goedkoper voor search-rendering (layout-keuze, niet diep redeneren).
        'search_model' => Env::get('ANTHROPIC_SEARCH_MODEL', 'claude-haiku-4-5-20251001'),
        'base_url' => 'https://api.anthropic.com/v1',
        // Container-generatie met grote tool-schema (emit_container) duurt soms tot ~60s.
        // Zoek-rendering (emit_page) is sneller. 120s buffer voorkomt timeouts in beide flows.
        'timeout' => 120,
        'version' => '2023-06-01',
    ],

    'upload' => [
        'expected_sha256' => Env::get('UPLOAD_EXPECTED_SHA256', ''),
        'max_file_size' => 5 * 1024 * 1024,
        'allowed_mime_types' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/octet-stream',
        ],
    ],

    'mcp' => [
        'gateway_url' => Env::get('MCP_GATEWAY_URL', 'http://localhost:3001/mcp'),
    ],

    // File-based rate limiting: kosten-/misbruikbescherming op publieke endpoints.
    // Window in seconden; max = aantal toegestane requests binnen dat window per IP.
    // Limieten zijn ruim voor demo-gebruik (presenter laat meerdere malen zien aan
    // verschillende publieken vanuit hetzelfde IP), maar nog steeds strak genoeg om
    // bot-misbruik op de Anthropic-API te blokkeren.
    'rate_limit' => [
        'state_dir' => dirname(__DIR__) . '/storage/ratelimit',
        'search'    => ['max' => 20, 'window' => 60],    // 20 zoekopdrachten per minuut
        'upload'    => ['max' => 15, 'window' => 600],   // 15 uploads per 10 min
        'regenerate'=> ['max' => 15, 'window' => 600],   // 15 seller-regeneraties per 10 min
    ],

    // Slugs die door /demo/upload én door regenerate beschermd zijn.
    // Alleen seed-slugs mogen seller.md herschrijven; demo-* containers blijven ephemeral.
    'demo' => [
        'regenerate_allowed_slugs' => ['houtwerk-amsterdam'],
    ],
];
