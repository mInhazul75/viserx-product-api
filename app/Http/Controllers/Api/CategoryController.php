<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Category\IndexCategoryRequest;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Responses\ApiResponse;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;

class CategoryController
{
    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    public function index(IndexCategoryRequest $request): JsonResponse
    {
        $categories = $this->categoryService->paginate($request->perPage());

        return ApiResponse::paginated('Categories retrieved successfully', $categories, CategoryResource::class);
    }

    public function show(int $id): JsonResponse
    {
        $category = $this->categoryService->find($id);

        return ApiResponse::success('Category retrieved successfully', new CategoryResource($category));
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create($request->toDto());

        return ApiResponse::success('Category created successfully', new CategoryResource($category), 201);
    }

    public function update(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $category = $this->categoryService->update($id, $request->toDto());

        return ApiResponse::success('Category updated successfully', new CategoryResource($category));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->categoryService->delete($id);

        return ApiResponse::success('Category deleted successfully');
    }
}
