<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Dto\Container;
use App\Services\Dto\Product;
use App\Services\Dto\SellerInfo;
use App\Services\Exceptions\ContainerNotFoundException;
use App\Services\Exceptions\InvalidContainerException;

final class ContainerReader
{
    public function __construct(private readonly string $basePath)
    {
    }

    /**
     * Valideert slug strict en leest alle container-bestanden van disk.
     *
     * @throws ContainerNotFoundException wanneer de slug niet bestaat
     * @throws InvalidContainerException wanneer een bestand corrupt is
     * @throws \InvalidArgumentException bij ongeldige slug (path-traversal)
     */
    public function load(string $slug): Container
    {
        $dir = $this->resolveDirectory($slug);

        $manifest = $this->readJson($dir . '/manifest.json');
        $productsData = $this->readJson($dir . '/products.json');
        $agentConfig = $this->readJsonOptional($dir . '/agent.json') ?? [];
        $discovery = $this->readJsonOptional($dir . '/discovery.json') ?? [];

        $sellerMd = $this->readTextOptional($dir . '/seller.md') ?? '';

        $products = array_map(
            fn(array $row): Product => Product::fromArray($row),
            $productsData['products'] ?? []
        );

        return new Container(
            slug: $slug,
            name: (string) ($manifest['name'] ?? $slug),
            type: (string) ($manifest['type'] ?? 'shop'),
            language: (string) ($manifest['language'] ?? 'nl'),
            manifest: $manifest,
            seller: SellerInfo::fromMarkdown($sellerMd, $manifest['owner'] ?? []),
            products: $products,
            agent: $agentConfig,
            discovery: $discovery,
            basePath: $dir,
            containerVersion: (string) ($manifest['container_version'] ?? 'unversioned'),
        );
    }

    /**
     * @return list<array{name: string, size: int, relative: string}>
     */
    public function listFiles(string $slug): array
    {
        $dir = $this->resolveDirectory($slug);
        $files = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($dir) + 1);
            if ($this->isInternalFile($relative)) {
                continue; // baseline/tmp-bestanden niet zichtbaar in publieke lijst
            }
            $files[] = [
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'relative' => $relative,
            ];
        }

        usort($files, fn($a, $b) => strcmp($a['relative'], $b['relative']));
        return $files;
    }

    public function exists(string $slug): bool
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return false;
        }
        $base = realpath($this->basePath);
        if ($base === false) {
            return false;
        }
        $target = realpath($base . DIRECTORY_SEPARATOR . $slug);
        return $target !== false
            && str_starts_with($target, $base . DIRECTORY_SEPARATOR)
            && is_dir($target)
            && is_file($target . '/manifest.json');
    }

    public function readFileContent(string $slug, string $relativePath): string
    {
        if ($this->isInternalFile($relativePath)) {
            throw new ContainerNotFoundException("Bestand bestaat niet: {$relativePath}");
        }

        $dir = $this->resolveDirectory($slug);
        $resolved = realpath($dir . '/' . $relativePath);

        if ($resolved === false || !str_starts_with($resolved, $dir . DIRECTORY_SEPARATOR)) {
            throw new \InvalidArgumentException("Verdacht pad: {$relativePath}");
        }

        if (!is_file($resolved)) {
            throw new ContainerNotFoundException("Bestand bestaat niet: {$relativePath}");
        }

        return (string) file_get_contents($resolved);
    }

    /**
     * Interne bestanden (baseline-snapshots, tmp-write-stages) horen niet in de
     * publieke file-route of in de bestandenlijst. Dot-prefixen worden ook geweerd.
     */
    private function isInternalFile(string $relativePath): bool
    {
        $name = basename($relativePath);
        return str_starts_with($name, '.')
            || str_ends_with($name, '.baseline')
            || str_ends_with($name, '.tmp')
            || str_ends_with($name, '.restore');
    }

    /**
     * @throws \InvalidArgumentException bij ongeldige slug
     * @throws ContainerNotFoundException wanneer map niet bestaat
     */
    private function resolveDirectory(string $slug): string
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new \InvalidArgumentException("Ongeldige slug: '{$slug}'. Alleen a-z, 0-9 en streepjes toegestaan.");
        }

        $base = realpath($this->basePath);
        if ($base === false) {
            throw new \RuntimeException("Storage-basis niet gevonden: {$this->basePath}");
        }

        $target = $base . DIRECTORY_SEPARATOR . $slug;
        $resolved = realpath($target);

        if ($resolved === false || !str_starts_with($resolved, $base . DIRECTORY_SEPARATOR)) {
            throw new ContainerNotFoundException("Container niet gevonden: {$slug}");
        }

        if (!is_dir($resolved)) {
            throw new ContainerNotFoundException("Container niet gevonden: {$slug}");
        }

        return $resolved;
    }

    private function readJson(string $path): array
    {
        if (!is_readable($path)) {
            throw new InvalidContainerException("Verplicht bestand mist: " . basename($path));
        }
        $raw = (string) file_get_contents($path);
        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidContainerException("JSON corrupt in " . basename($path) . ": " . $e->getMessage(), 0, $e);
        }
        if (!is_array($data)) {
            throw new InvalidContainerException("Onverwachte JSON in " . basename($path));
        }
        return $data;
    }

    private function readJsonOptional(string $path): ?array
    {
        if (!is_readable($path)) {
            return null;
        }
        return $this->readJson($path);
    }

    private function readTextOptional(string $path): ?string
    {
        if (!is_readable($path)) {
            return null;
        }
        return (string) file_get_contents($path);
    }
}
