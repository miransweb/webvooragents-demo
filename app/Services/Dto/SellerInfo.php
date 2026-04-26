<?php

declare(strict_types=1);

namespace App\Services\Dto;

final class SellerInfo
{
    public function __construct(
        public readonly string $name,
        public readonly string $location,
        public readonly string $bodyMarkdown,
        /** @var array<string, mixed> */
        public readonly array $frontmatter,
        /** @var array<string, mixed> */
        public readonly array $ownerMeta,
    ) {
    }

    public static function fromMarkdown(string $raw, array $ownerMeta = []): self
    {
        $frontmatter = [];
        $body = $raw;

        if (str_starts_with(ltrim($raw), '---')) {
            $trimmed = ltrim($raw);
            $closing = strpos($trimmed, '---', 3);
            if ($closing !== false) {
                $frontmatterRaw = substr($trimmed, 3, $closing - 3);
                $body = ltrim(substr($trimmed, $closing + 3));

                foreach (explode("\n", $frontmatterRaw) as $line) {
                    $line = trim($line);
                    if ($line === '' || !str_contains($line, ':')) {
                        continue;
                    }
                    [$k, $v] = explode(':', $line, 2);
                    $frontmatter[trim($k)] = trim($v);
                }
            }
        }

        return new self(
            name: (string) ($frontmatter['name'] ?? $ownerMeta['name'] ?? 'Onbekend'),
            location: (string) ($frontmatter['region'] ?? $ownerMeta['address'] ?? ''),
            bodyMarkdown: $body,
            frontmatter: $frontmatter,
            ownerMeta: $ownerMeta,
        );
    }
}
