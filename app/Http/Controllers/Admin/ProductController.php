<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SaveProductRequest;
use App\Http\Requests\Product\IndexProductRequest;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ProductController
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly CategoryService $categoryService,
    ) {
    }

    public function index(IndexProductRequest $request): View|RedirectResponse
    {
        $filters = $request->toDto();
        $products = $this->productService->paginate($filters);

        if ($products->isEmpty() && $products->currentPage() > 1) {
            return redirect()->to($products->url($products->lastPage()));
        }

        return view('admin.products.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => $this->categoryService->all(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => null,
            'categories' => $this->categoryService->all(),
        ]);
    }

    public function store(SaveProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create($request->toDto(), $request->user()->id);
        $this->productService->addImages($product->id, $request->images());

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully');
    }

    public function edit(int $id): View
    {
        return view('admin.products.form', [
            'product' => $this->productService->find($id),
            'categories' => $this->categoryService->all(),
        ]);
    }

    public function update(SaveProductRequest $request, int $id): RedirectResponse
    {
        $this->productService->update($id, $request->toDto());
        $this->productService->removeImages($id, $request->removedImageIds());
        $this->productService->addImages($id, $request->images());

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->productService->delete($id);

        return back()->with('success', 'Product deleted successfully');
    }
}
