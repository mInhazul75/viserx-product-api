<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Product\ProductData;
use App\DTOs\Product\ProductFilterData;
use App\DTOs\Product\ProductNotificationData;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Jobs\ProductCreatedJob;
use App\Jobs\ProductNotificationJob;
use App\Jobs\ProductUpdatedJob;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly Dispatcher $dispatcher,
    ) {
    }

    public function paginate(ProductFilterData $filters): LengthAwarePaginator
    {
        return $this->products->paginate($filters);
    }

    public function find(int $id): Product
    {
        return $this->products->findOrFail($id);
    }

    public function findBySlug(string $slug): Product
    {
        return $this->products->findBySlugOrFail($slug);
    }

    public function create(ProductData $data, int $userId): Product
    {
        $product = DB::transaction(fn () => $this->products->create($data, $userId));

        $this->notify(new ProductCreatedJob(ProductNotificationData::fromProduct($product)));

        return $product;
    }

    public function update(int $id, ProductData $data): Product
    {
        $product = $this->products->findOrFail($id);
        $product = DB::transaction(fn () => $this->products->update($product, $data));

        $this->notify(new ProductUpdatedJob(ProductNotificationData::fromProduct($product)));

        return $product;
    }

    public function delete(int $id): void
    {
        $product = $this->products->findOrFail($id);
        $paths = $product->images->pluck('path')->all();

        $this->products->delete($product);
        $this->deleteFiles($paths);
    }

    public function addImages(int $id, array $files): Product
    {
        $product = $this->products->findOrFail($id);
        $paths = [];

        try {
            foreach ($files as $file) {
                $path = $file->store("products/{$id}", ProductImage::DISK);

                if ($path === false) {
                    throw new RuntimeException('The product image could not be stored.');
                }

                $paths[] = $path;
            }

            return DB::transaction(fn () => $this->products->addImages($product, $paths));
        } catch (Throwable $exception) {
            $this->deleteFiles($paths);

            throw $exception;
        }
    }

    public function removeImages(int $id, array $imageIds): void
    {
        $product = $this->products->findOrFail($id);
        $paths = $this->products->removeImages($product, $imageIds);

        $this->deleteFiles($paths);
    }

    public function removeImage(int $id, int $imageId): Product
    {
        $product = $this->products->findOrFail($id);
        $product->images()->findOrFail($imageId);

        $this->removeImages($id, [$imageId]);

        return $this->products->findOrFail($id);
    }

    private function deleteFiles(array $paths): void
    {
        Storage::disk(ProductImage::DISK)->delete($paths);
    }

    private function notify(ProductNotificationJob $job): void
    {
        // product is already saved, so a queue error should not fail the request
        try {
            $this->dispatcher->dispatch($job);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
