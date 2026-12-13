<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\DeleteCatalogEntryRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\Admin\AdminPaginator;
use App\Services\Admin\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ProductController
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => AdminPaginator::paginate(Product::with('category')->latest('id')),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ProductRequest $request, ProductService $service): RedirectResponse
    {
        $service->save(new Product, $request->productData());

        return to_route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(ProductRequest $request, Product $product, ProductService $service): RedirectResponse
    {
        $service->save($product, $request->productData());

        return to_route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(DeleteCatalogEntryRequest $request, Product $product, ProductService $service): RedirectResponse
    {
        $service->delete($product);

        return to_route('admin.products.index')->with('success', 'Product deleted.');
    }
}
