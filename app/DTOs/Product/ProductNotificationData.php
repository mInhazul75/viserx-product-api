<?php

declare(strict_types=1);

namespace App\DTOs\Product;

use App\Models\Product;

class ProductNotificationData
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $price,
        public readonly string $categoryName,
        public readonly string $occurredAt,
    ) {
    }

    public static function fromProduct(Product $product): self
    {
        return new self(
            $product->id,
            $product->name,
            $product->description,
            $product->price,
            $product->category->name,
            $product->updated_at->toDateTimeString(),
        );
    }
}
