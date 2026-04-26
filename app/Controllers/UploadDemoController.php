<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\View;
use App\Services\AnthropicClient;
use App\Services\ContainerGenerator;
use App\Services\Exceptions\GenerationFailedException;

final class UploadDemoController
{
    public function show(Request $request, array $params): void
    {
        Response::html(View::renderWithLayout('demo/upload', [
            'title' => 'Upload-demo — WebVoorAgents',
            'seed_excel_url' => '/demo/upload/sample',
        ]));
    }

    public function sample(Request $request, array $params): void
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $path = ($config['storage']['seeds'] ?? '') . '/houtwerk-source.xlsx';

        if (!is_file($path)) {
            Response::notFound('Demo-Excel niet gevonden');
            return;
        }

        http_response_code(200);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="houtwerk-source.xlsx"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }

    public function process(Request $request, array $params): void
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';

        $rl = $config['rate_limit']['upload'];
        if (!Security::checkRateLimit('upload', $rl['max'], $rl['window'], $config['rate_limit']['state_dir'])) {
            Security::rejectRateLimited($rl['window'], asJson: true);
            return;
        }

        Response::beginStream();

        try {
            $file = $request->file('excel');

            if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                Response::writeEvent('error', ['message' => 'Geen bestand ontvangen']);
                return;
            }

            if (($file['size'] ?? 0) > ($config['upload']['max_file_size'] ?? 5_000_000)) {
                Response::writeEvent('error', ['message' => 'Bestand te groot']);
                return;
            }

            $expectedSha = $config['upload']['expected_sha256'] ?? '';
            if ($expectedSha === '') {
                Response::writeEvent('error', [
                    'message' => 'UPLOAD_EXPECTED_SHA256 is niet ingesteld in .env — demo weigert willekeurige uploads.',
                ]);
                return;
            }

            $actualSha = hash_file('sha256', $file['tmp_name']);
            if (!hash_equals($expectedSha, $actualSha)) {
                Response::writeEvent('error', [
                    'message' => 'SHA-256 van upload matcht niet met de verwachte demo-Excel.',
                ]);
                return;
            }

            $sellerBlurb = trim((string) $request->input('seller_blurb', ''));

            if (mb_strlen($sellerBlurb) < 30) {
                Response::writeEvent('error', [
                    'message' => 'Verkopersblurb is te kort — minimaal 30 tekens, anders moet de AI verzinnen.',
                ]);
                return;
            }

            if (mb_strlen($sellerBlurb) > 2000) {
                Response::writeEvent('error', [
                    'message' => 'Verkopersblurb is te lang — houd het onder 2000 tekens.',
                ]);
                return;
            }

            $anthropic = new AnthropicClient(
                apiKey: (string) $config['anthropic']['api_key'],
                model: (string) $config['anthropic']['model'],
                baseUrl: (string) $config['anthropic']['base_url'],
                timeoutSeconds: (int) $config['anthropic']['timeout'],
                apiVersion: (string) $config['anthropic']['version'],
            );

            $generator = new ContainerGenerator(
                anthropic: $anthropic,
                storagePath: $config['storage']['containers'],
            );

            $slug = $generator->generate(
                excelPath: $file['tmp_name'],
                sellerBlurb: $sellerBlurb,
                onProgress: function (string $stage, array $data) {
                    Response::writeEvent('stage', array_merge(['stage' => $stage], $data));
                },
            );

            Response::writeEvent('complete', ['slug' => $slug]);
        } catch (GenerationFailedException $e) {
            Response::writeEvent('error', [
                'stage' => $e->stage,
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            Response::writeEvent('error', [
                'stage' => 'unexpected',
                'message' => $e->getMessage(),
            ]);
        } finally {
            Response::closeStream();
        }
    }
}
