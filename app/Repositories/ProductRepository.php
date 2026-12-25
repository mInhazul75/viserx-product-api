<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Product\ProductData;
use App\DTOs\Product\ProductFilterData;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository implements ProductRepositoryInterface
{
    private array $relations = ['category', 'user', 'variants', 'images'];

    public function paginate(ProductFilterData $filters): LengthAwarePaginator
    {
        $query = Product::with($this->relations);

        if ($filters->search !== null) {
            // escape % and _ so they are searched as normal characters
            $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters->search);
            $query->whereRaw("name LIKE ? ESCAPE '!'", ["%{$search}%"]);
        }

        if ($filters->categoryId !== null) {
            $query->where('category_id', $filters->categoryId);
        }

        return $query->orderBy($filters->sortBy, $filters->sortDirection)
            ->orderBy('id', $filters->sortDirection)
            ->paginate($filters->perPage)
            ->withQueryString();
    }

    public function count(): int
    {
        return Product::count();
    }

    public function totalStock(): int
    {
        return (int) Product::sum('stock');
    }

    public function countStockBetween(int $min, int $max): int
    {
        return Product::whereBetween('stock', [$min, $max])->count();
    }

    public function lowStock(int $max, int $limit): Collection
    {
        return Product::with('category')
            ->where('stock', '<=', $max)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    public function findOrFail(int $id): Product
    {
        return Product::with($this->relations)->findOrFail($id);
    }

    public function findBySlugOrFail(string $slug): Product
    {
        return Product::with($this->relations)->where('slug', $slug)->firstOrFail();
    }

    public function create(ProductData $data, int $userId): Product
    {
        $product = new Product($data->toArray());
        $product->user_id = $userId;
        $product->save();

        $this->saveVariants($product, $data->variants);

        return $product->load($this->relations);
    }

    public function update(Product $product, ProductData $data): Product
    {
        $product->update($data->toArray());

        $this->saveVariants($product, $data->variants);

        return $product->load($this->relations);
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function addImages(Product $product, array $paths): Product
    {
        foreach ($paths as $path) {
            $product->images()->create(['path' => $path]);
        }

        return $product->load($this->relations);
    }

    public function removeImages(Product $product, array $imageIds): array
    {
        $paths = $product->images()->whereIn('id', $imageIds)->pluck('path')->all();

        $product->images()->whereIn('id', $imageIds)->delete();

        return $paths;
    }

    private function saveVariants(Product $product, ?array $variants): void
    {
        if ($variants !== null) {
            $ids = collect($variants)->pluck('id')->filter();
            $product->variants()->whereNotIn('id', $ids)->delete();

            // sku is unique, so clear it first in case two variants swap their sku
            $product->variants()->update(['sku' => null]);

            foreach ($variants as $variant) {
                $product->variants()->findOrNew($variant->id)->fill($variant->toArray())->save();
            }
        }

        // product stock = total stock of its variants
        if ($product->variants()->exists()) {
            $product->update(['stock' => (int) $product->variants()->sum('stock')]);
        }
    }
}
