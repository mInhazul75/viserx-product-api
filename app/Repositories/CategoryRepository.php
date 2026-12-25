<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Category\CategoryData;
use App\Interfaces\Repositories\CategoryRepositoryInterface;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository implements CategoryRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return Category::withCount('products')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function all(): Collection
    {
        return Category::orderBy('name')->get();
    }

    public function count(): int
    {
        return Category::count();
    }

    public function findOrFail(int $id): Category
    {
        return Category::withCount('products')->findOrFail($id);
    }

    public function create(CategoryData $data): Category
    {
        $category = Category::create($data->toArray());

        return $category->loadCount('products');
    }

    public function update(Category $category, CategoryData $data): Category
    {
        $category->update($data->toArray());

        return $category->loadCount('products');
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }
}
