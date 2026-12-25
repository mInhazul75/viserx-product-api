<?php

declare(strict_types=1);

namespace App\Interfaces\Repositories;

use App\DTOs\Category\CategoryData;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CategoryRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator;

    public function all(): Collection;

    public function count(): int;

    public function findOrFail(int $id): Category;

    public function create(CategoryData $data): Category;

    public function update(Category $category, CategoryData $data): Category;

    public function delete(Category $category): void;
}
