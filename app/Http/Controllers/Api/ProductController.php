<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Product\IndexProductRequest;
use App\Http\Requests\Product\StoreProductImagesRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ProductController
{
    public function __construct(private readonly ProductService $productService)
    {
    }

    public function index(IndexProductRequest $request): JsonResponse
    {
        $products = $this->productService->paginate($request->toDto());

        return ApiResponse::paginated('Products retrieved successfully', $products, ProductResource::class);
    }

    public function show(int $id): JsonResponse
    {
        $product = $this->productService->find($id);

        return ApiResponse::success('Product retrieved successfully', new ProductResource($product));
    }

    public function showBySlug(string $slug): JsonResponse
    {
        $product = $this->productService->findBySlug($slug);

        return ApiResponse::success('Product retrieved successfully', new ProductResource($product));
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->toDto(), $request->user()->id);

        return ApiResponse::success('Product created successfully', new ProductResource($product), 201);
    }

    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        Gate::authorize('update', $this->productService->find($id));

        $product = $this->productService->update($id, $request->toDto());

        return ApiResponse::success('Product updated successfully', new ProductResource($product));
    }

    public function destroy(int $id): JsonResponse
    {
        Gate::authorize('delete', $this->productService->find($id));

        $this->productService->delete($id);

        return ApiResponse::success('Product deleted successfully');
    }

    public function storeImages(StoreProductImagesRequest $request, int $id): JsonResponse
    {
        Gate::authorize('update', $this->productService->find($id));

        $product = $this->productService->addImages($id, $request->images());

        return ApiResponse::success('Product images added successfully', new ProductResource($product), 201);
    }

    public function destroyImage(int $id, int $imageId): JsonResponse
    {
        Gate::authorize('update', $this->productService->find($id));

        $product = $this->productService->removeImage($id, $imageId);

        return ApiResponse::success('Product image deleted successfully', new ProductResource($product));
    }
}
