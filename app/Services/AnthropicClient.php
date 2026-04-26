<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Exceptions\AnthropicException;

/**
 * Thin-ish wrapper rond de Anthropic Messages API.
 * Ondersteunt:
 * - Niet-streaming (/v1/messages met json response)
 * - Streaming (/v1/messages met stream: true, SSE line buffer + event dispatch)
 * - Tool-use (forced tool_choice voor structured output)
 * - 429 retry met Retry-After, typed exceptions per error.type
 */
final class AnthropicClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl = 'https://api.anthropic.com/v1',
        private readonly int $timeoutSeconds = 60,
        private readonly string $apiVersion = '2023-06-01',
    ) {
        if ($this->apiKey === '' || str_starts_with($this->apiKey, 'sk-ant-api03-REPLACE')) {
            throw new AnthropicException('ANTHROPIC_API_KEY ontbreekt of is nog een placeholder.');
        }
    }

    /**
     * Niet-streaming call. Retourneert ruwe response als array.
     *
     * @param list<array{role: string, content: mixed}> $messages
     * @param array<string, mixed> $opts  (bv. tools, tool_choice, system, max_tokens)
     * @return array<string, mixed>
     */
    public function messages(array $messages, array $opts = []): array
    {
        $payload = array_merge([
            'model' => $this->model,
            'max_tokens' => 4096,
            'messages' => $messages,
        ], $opts);

        $response = $this->request('POST', '/messages', $payload);
        return json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Streaming call. Roept $onEvent aan voor elk ontvangen SSE-event.
     * $onEvent krijgt (string $eventName, array $data).
     *
     * @param list<array{role: string, content: mixed}> $messages
     * @param array<string, mixed> $opts
     * @param callable(string, array): void $onEvent
     */
    public function stream(array $messages, array $opts, callable $onEvent): void
    {
        $payload = array_merge([
            'model' => $this->model,
            'max_tokens' => 4096,
            'stream' => true,
            'messages' => $messages,
        ], $opts);

        $ch = curl_init($this->baseUrl . '/messages');
        $buffer = '';

        $attempt = 0;
        $maxAttempts = 3;

        beginRequest:
        $attempt++;

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: text/event-stream',
                'x-api-key: ' . $this->apiKey,
                'anthropic-version: ' . $this->apiVersion,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_TIMEOUT => $this->timeoutSeconds * 2,
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$buffer, $onEvent) {
                $buffer .= $chunk;
                while (($pos = strpos($buffer, "\n\n")) !== false) {
                    $raw = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 2);
                    $this->dispatchEvent($raw, $onEvent);
                }
                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($httpCode === 429 && $attempt < $maxAttempts) {
            $retryAfter = 2;
            usleep($retryAfter * 1_000_000);
            $buffer = '';
            goto beginRequest;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new AnthropicException("Anthropic API returned {$httpCode}: {$err}");
        }

        // Flush laatste event uit buffer
        if (trim($buffer) !== '') {
            $this->dispatchEvent($buffer, $onEvent);
        }

        curl_close($ch);
    }

    /**
     * Forced tool-use voor structured output. Retourneert het `input`-object van de tool_use block.
     *
     * @param list<array{role: string, content: mixed}> $messages
     * @param array<string, mixed> $toolSchema  ($schema formaat: {name, description, input_schema})
     * @param array<string, mixed> $extraOpts
     * @return array<string, mixed>
     */
    public function toolCall(array $messages, array $toolSchema, array $extraOpts = []): array
    {
        $response = $this->messages($messages, array_merge([
            'tools' => [$toolSchema],
            'tool_choice' => ['type' => 'tool', 'name' => $toolSchema['name']],
        ], $extraOpts));

        foreach ($response['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'tool_use' && ($block['name'] ?? '') === $toolSchema['name']) {
                return $block['input'] ?? [];
            }
        }

        throw new AnthropicException("Geen tool_use block gevonden in response voor tool '{$toolSchema['name']}'.");
    }

    private function dispatchEvent(string $raw, callable $onEvent): void
    {
        $lines = explode("\n", trim($raw));
        $eventName = 'message';
        $dataParts = [];

        foreach ($lines as $line) {
            if (str_starts_with($line, 'event:')) {
                $eventName = trim(substr($line, 6));
            } elseif (str_starts_with($line, 'data:')) {
                $dataParts[] = trim(substr($line, 5));
            }
        }

        if ($dataParts === []) {
            return;
        }

        $data = implode("\n", $dataParts);
        $decoded = json_decode($data, true);

        if (is_array($decoded)) {
            $onEvent($eventName, $decoded);
        }
    }

    private function request(string $method, string $path, array $body): string
    {
        $ch = curl_init($this->baseUrl . $path);

        $attempt = 0;
        $maxAttempts = 3;

        beginRequest:
        $attempt++;

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-api-key: ' . $this->apiKey,
                'anthropic-version: ' . $this->apiVersion,
            ],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);

        if ($httpCode === 429 && $attempt < $maxAttempts) {
            usleep(2 * 1_000_000);
            goto beginRequest;
        }

        if ($response === false) {
            curl_close($ch);
            throw new AnthropicException("cURL-fout: {$err}");
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            curl_close($ch);
            $decoded = json_decode((string) $response, true);
            $message = $decoded['error']['message'] ?? (string) $response;
            $type = $decoded['error']['type'] ?? 'api_error';
            throw new AnthropicException("Anthropic [{$type}] HTTP {$httpCode}: {$message}");
        }

        curl_close($ch);
        return (string) $response;
    }
}
