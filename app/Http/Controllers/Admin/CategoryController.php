<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\DeleteCatalogEntryRequest;
use App\Models\Category;
use App\Services\Admin\AdminPaginator;
use App\Services\Admin\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final readonly class CategoryController
{
    public function __construct(private CategoryService $categories) {}

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => AdminPaginator::paginate(
                Category::with('parent')->withCount(['children', 'products'])->orderBy('name')
            ),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create', ['parents' => $this->categories->parents()]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->categories->save(new Category, $request->validated());

        return to_route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => $this->categories->parents($category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->save($category, $request->validated());

        return to_route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(DeleteCatalogEntryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->delete($category);

        return to_route('admin.categories.index')->with('success', 'Category deleted.');
    }
}
