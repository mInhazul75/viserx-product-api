<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Category\CategoryData;
use App\Exceptions\CategoryHasProductsException;
use App\Interfaces\Repositories\CategoryRepositoryInterface;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;

class CategoryService
{
    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    public function paginate(int $perPage): LengthAwarePaginator
    {
        return $this->categories->paginate($perPage);
    }

    public function all(): Collection
    {
        return $this->categories->all();
    }

    public function find(int $id): Category
    {
        return $this->categories->findOrFail($id);
    }

    public function create(CategoryData $data): Category
    {
        return $this->categories->create($data);
    }

    public function update(int $id, CategoryData $data): Category
    {
        $category = $this->categories->findOrFail($id);

        return $this->categories->update($category, $data);
    }

    public function delete(int $id): void
    {
        $category = $this->categories->findOrFail($id);

        if ($category->products_count > 0) {
            throw new CategoryHasProductsException();
        }

        try {
            $this->categories->delete($category);
        } catch (QueryException $exception) {
            // 23000 = foreign key error, a product was added in the meantime
            if ((string) $exception->getCode() === '23000') {
                throw new CategoryHasProductsException($exception);
            }

            throw $exception;
        }
    }
}
