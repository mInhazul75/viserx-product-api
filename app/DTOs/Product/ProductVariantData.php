<?php

declare(strict_types=1);

namespace App\DTOs\Product;

class ProductVariantData
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly ?string $sku,
        public readonly ?string $price,
        public readonly int $stock,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) ? (int) $data['id'] : null,
            $data['name'],
            $data['sku'] ?? null,
            isset($data['price']) ? (string) $data['price'] : null,
            (int) $data['stock'],
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'sku' => $this->sku,
            'price' => $this->price,
            'stock' => $this->stock,
        ];
    }
}
