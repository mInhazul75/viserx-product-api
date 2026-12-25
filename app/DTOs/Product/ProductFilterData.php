<?php

declare(strict_types=1);

namespace App\DTOs\Product;

class ProductFilterData
{
    public function __construct(
        public readonly ?string $search,
        public readonly ?int $categoryId,
        public readonly string $sortBy,
        public readonly string $sortDirection,
        public readonly int $perPage,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['search'] ?? null,
            isset($data['category_id']) ? (int) $data['category_id'] : null,
            $data['sort_by'] ?? 'created_at',
            $data['sort_direction'] ?? 'desc',
            (int) ($data['per_page'] ?? 15),
        );
    }
}
