<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\CategoryHasProductsException;
use App\Http\Requests\Category\IndexCategoryRequest;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Services\CategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CategoryController
{
    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    public function index(IndexCategoryRequest $request): View|RedirectResponse
    {
        $categories = $this->categoryService->paginate($request->perPage());

        if ($categories->isEmpty() && $categories->currentPage() > 1) {
            return redirect()->to($categories->url($categories->lastPage()));
        }

        return view('admin.categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => null]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categoryService->create($request->toDto());

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully');
    }

    public function edit(int $id): View
    {
        return view('admin.categories.form', ['category' => $this->categoryService->find($id)]);
    }

    public function update(UpdateCategoryRequest $request, int $id): RedirectResponse
    {
        $this->categoryService->update($id, $request->toDto());

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully');
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $this->categoryService->delete($id);
        } catch (CategoryHasProductsException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Category deleted successfully');
    }
}
