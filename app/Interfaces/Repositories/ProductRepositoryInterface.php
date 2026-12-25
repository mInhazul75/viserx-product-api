<?php

declare(strict_types=1);

namespace App\Interfaces\Repositories;

use App\DTOs\Product\ProductData;
use App\DTOs\Product\ProductFilterData;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface
{
    public function paginate(ProductFilterData $filters): LengthAwarePaginator;

    public function count(): int;

    public function totalStock(): int;

    public function countStockBetween(int $min, int $max): int;

    public function lowStock(int $max, int $limit): Collection;

    public function findOrFail(int $id): Product;

    public function findBySlugOrFail(string $slug): Product;

    public function create(ProductData $data, int $userId): Product;

    public function update(Product $product, ProductData $data): Product;

    public function delete(Product $product): void;

    public function addImages(Product $product, array $paths): Product;

    public function removeImages(Product $product, array $imageIds): array;
}
