<?php

declare(strict_types=1);

// PHP built-in server (lokaal): laat statische bestanden direct af.
// Op Apache/TransIP doet .htaccess RewriteCond %{REQUEST_FILENAME} -f hetzelfde.
if (PHP_SAPI === 'cli-server') {
    $requested = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    $candidate = __DIR__ . $requested;
    if ($requested !== '/' && is_file($candidate)) {
        return false;
    }
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Security;
use App\Core\View;
use App\Services\ContainerJanitor;

$root = dirname(__DIR__);

Env::load($root . '/.env');
View::configure($root . '/app/Views');

$config = require $root . '/config/app.php';

// Forceer productie-defaults (debug uit, X-Powered-By weg) als APP_ENV=production.
$config = Security::bootstrap($config);

if ($config['debug'] ?? false) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

set_exception_handler(function (\Throwable $e) use ($config): void {
    http_response_code(500);
    // Alleen in dev: lek de stack trace. In productie nooit (laat APP_ENV=production zien).
    if ($config['debug'] ?? false) {
        Response::html(
            '<pre style="padding:2rem;font:14px monospace">'
            . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8')
            . '</pre>'
        );
    } else {
        // Log naar PHP error log; user krijgt generieke melding.
        error_log('webvooragents uncaught: ' . $e::class . ': ' . $e->getMessage());
        Response::error('Er ging iets mis.');
    }
});

// Opportunistische cleanup: verwijdert oude demo-containers en herstelt aangepaste
// seed seller.md naar baseline. Throttled op 60s zodat het iedere request goedkoop is.
(new ContainerJanitor($config['storage']['containers']))->sweepIfDue();

$router = new Router();

$router->get('/', [\App\Controllers\HomeController::class, 'index']);
$router->get('/preview', [\App\Controllers\ContainerController::class, 'preview']);
$router->get('/c/{slug}', [\App\Controllers\ContainerController::class, 'show']);
$router->get('/c/{slug}/bestanden', [\App\Controllers\ContainerController::class, 'files']);
$router->get('/c/{slug}/file/{file_path}', [\App\Controllers\ContainerController::class, 'file']);
$router->post('/c/{slug}/seller/regenerate', [\App\Controllers\ContainerController::class, 'regenerateSeller']);
$router->get('/demo/upload', [\App\Controllers\UploadDemoController::class, 'show']);
$router->get('/demo/upload/sample', [\App\Controllers\UploadDemoController::class, 'sample']);
$router->post('/demo/upload/process', [\App\Controllers\UploadDemoController::class, 'process']);
$router->get('/demo/search', [\App\Controllers\SearchDemoController::class, 'show']);
$router->post('/demo/search/stream', [\App\Controllers\SearchDemoController::class, 'stream']);

$router->dispatch(Request::capture());
