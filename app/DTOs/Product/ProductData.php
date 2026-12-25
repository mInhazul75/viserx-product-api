<?php

declare(strict_types=1);

namespace App\DTOs\Product;

class ProductData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $price,
        public readonly int $categoryId,
        public readonly ?int $stock = null,
        public readonly ?array $variants = null,
        public readonly ?string $slug = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $stock = isset($data['stock']) ? (int) $data['stock'] : null;
        $variants = null;

        // variants not sent = keep the old ones, empty = remove all
        if (array_key_exists('variants', $data)) {
            $variants = [];

            foreach ($data['variants'] ?? [] as $variant) {
                $variants[] = ProductVariantData::fromArray($variant);
            }
        }

        return new self(
            $data['name'],
            $data['description'] ?? null,
            (string) $data['price'],
            (int) $data['category_id'],
            $stock,
            $variants,
            $data['slug'] ?? null,
        );
    }

    public function toArray(): array
    {
        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'category_id' => $this->categoryId,
        ];

        if ($this->stock !== null) {
            $data['stock'] = $this->stock;
        }

        // empty slug = generate it on create, keep the old one on edit
        if ($this->slug !== null) {
            $data['slug'] = $this->slug;
        }

        return $data;
    }
}
