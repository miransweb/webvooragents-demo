<?php

declare(strict_types=1);

namespace App\Services\Dto;

final class Product
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $category,
        public readonly string $material,
        public readonly string $description,
        public readonly float $price,
        public readonly string $currency,
        public readonly bool $inStock,
        public readonly int $leadTimeWeeks,
        public readonly ?string $dimensions,
        /** @var list<string> */
        public readonly array $keywords,
        public readonly array $raw,
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) ($row['id'] ?? ''),
            name: (string) ($row['name'] ?? 'Onbekend product'),
            category: (string) ($row['category'] ?? 'overig'),
            material: (string) ($row['material'] ?? ''),
            description: (string) ($row['description'] ?? ''),
            price: (float) ($row['price'] ?? 0),
            currency: (string) ($row['currency'] ?? 'EUR'),
            inStock: (bool) ($row['in_stock'] ?? true),
            leadTimeWeeks: (int) ($row['lead_time_weeks'] ?? 0),
            dimensions: isset($row['dimensions']) ? (string) $row['dimensions'] : null,
            keywords: array_values(array_map('strval', $row['keywords'] ?? [])),
            raw: $row,
        );
    }

    public function formattedPrice(): string
    {
        $formatted = number_format($this->price, 0, ',', '.');
        return match ($this->currency) {
            'EUR' => '€ ' . $formatted,
            default => $formatted . ' ' . $this->currency,
        };
    }

    public function leadTimeLabel(): string
    {
        if ($this->inStock && $this->leadTimeWeeks > 0) {
            return $this->leadTimeWeeks . ' weken levertijd';
        }
        if (!$this->inStock) {
            return 'Op bestelling — ' . $this->leadTimeWeeks . ' weken';
        }
        return 'Direct leverbaar';
    }
}
