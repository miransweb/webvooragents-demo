<?php

declare(strict_types=1);

namespace App\Services\Dto;

final class Container
{
    /**
     * @param list<Product> $products
     * @param array<string, mixed> $manifest
     * @param array<string, mixed> $agent
     * @param array<string, mixed> $discovery
     */
    /**
     * Optionele asset-overrides: maken een "preview"-container mogelijk waar de tekst
     * uit een demo-upload komt, maar de foto's uit de seed-container worden geserveerd.
     * Default null → Container gebruikt z'n eigen slug/basePath voor assets.
     */
    public ?string $assetSourceSlug = null;
    public ?string $assetSourceBasePath = null;

    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $type,
        public readonly string $language,
        public readonly array $manifest,
        public readonly SellerInfo $seller,
        public readonly array $products,
        public readonly array $agent,
        public readonly array $discovery,
        public readonly string $basePath,
        public readonly string $containerVersion,
    ) {
    }

    /**
     * Stel een externe container in als bron voor assets (foto's). assetUrl() en
     * productImageUrl() wijzen daarna naar `/c/{externe-slug}/file/...` i.p.v.
     * deze container zelf. Gebruikt door de preview-route die demo-tekst combineert
     * met seed-foto's.
     */
    public function setAssetSource(string $slug, string $basePath): void
    {
        $this->assetSourceSlug = $slug;
        $this->assetSourceBasePath = $basePath;
    }

    public function getProduct(string $id): ?Product
    {
        foreach ($this->products as $product) {
            if ($product->id === $id) {
                return $product;
            }
        }
        return null;
    }

    /**
     * @return list<Product>
     */
    public function productsByCategory(string $category): array
    {
        return array_values(array_filter(
            $this->products,
            fn(Product $p): bool => $p->category === $category
        ));
    }

    /**
     * @return list<string>
     */
    public function categories(): array
    {
        $cats = [];
        foreach ($this->products as $product) {
            if (!in_array($product->category, $cats, true)) {
                $cats[] = $product->category;
            }
        }
        return $cats;
    }

    public function productCount(): int
    {
        return count($this->products);
    }

    public function originalBlurb(): string
    {
        return (string) ($this->manifest['original_blurb'] ?? '');
    }

    /**
     * Bouwt een asset-URL (`/c/{slug}/file/assets/...`) en valt terug op een placeholder
     * als het echte bestand niet bestaat. Voorkomt 404'jes in de view zonder dat we
     * iedere foto handmatig hoeven te checken.
     */
    public function assetUrl(string $relative, string $fallback = 'assets/placeholder.svg'): string
    {
        $clean = ltrim($relative, '/');
        if (!preg_match('#^[a-z0-9._/-]+$#i', $clean) || str_contains($clean, '..')) {
            $clean = $fallback;
        }

        // Als een asset-source ingesteld is (bijv. preview-mode: demo-tekst + seed-foto's),
        // checken we daar het bestand en linken we naar dáár. Anders gebruiken we self.
        $assetSlug     = $this->assetSourceSlug     ?? $this->slug;
        $assetBasePath = $this->assetSourceBasePath ?? $this->basePath;

        if (!is_file($assetBasePath . '/' . $clean)) {
            $clean = $fallback;
        }
        return "/c/{$assetSlug}/file/{$clean}";
    }

    public function productImageUrl(Product $product): string
    {
        return $this->assetUrl("assets/{$product->id}.jpg");
    }
}
