<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

final readonly class CatalogService
{
    public function browse(int $category, string $search, string $sort, int $page): array
    {
        [$column, $direction] = match ($sort) {
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'name_asc' => ['name', 'asc'],
            'date_asc' => ['created_at', 'asc'],
            'date_desc' => ['created_at', 'desc'],
            default => ['id', 'desc'],
        };

        $query = Product::with('category')->where('is_active', true)
            ->when($category > 0, fn (Builder $query): Builder => $query->where('category_id', $category))
            ->when($search !== '', fn (Builder $query): Builder => $query->where(
                fn (Builder $query): Builder => $query->whereLike('name', "%{$search}%")->orWhereLike('description', "%{$search}%")
            ))
            ->orderBy($column, $direction);

        if ($column !== 'id') {
            $query->orderBy('id', $direction);
        }

        $total = $query->count();
        $page = max(1, min($page, (int) ceil($total / 6)));
        $products = $query->paginate(6, page: $page, total: $total)->withQueryString();

        // Database cache rejects PHP objects. Hydrate only after reading the scalar rows.
        $rows = Cache::remember('catalog.categories', 3600, static fn (): array => Category::orderBy('id')
            ->get(['id', 'name', 'parent_id'])->toArray());
        $categories = Category::hydrate($rows);

        return compact('products', 'categories');
    }
}
