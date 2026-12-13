<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CategoryService
{
    public function parents(?Category $category = null): Collection
    {
        $categories = Category::orderBy('name')->get(['id', 'name', 'parent_id']);

        if (! $category) {
            return $categories;
        }

        $parents = $categories->pluck('parent_id', 'id')->all();

        return $categories->reject(fn (Category $candidate): bool => $this->createsCycle($category->id, $candidate->id, $parents));
    }

    public function save(Category $category, array $attributes): void
    {
        try {
            DB::transaction(function () use ($category, $attributes): void {
                // Serialize hierarchy changes so two edits cannot create a cycle together.
                $parents = Category::orderBy('id')->lockForUpdate()->pluck('parent_id', 'id')->all();
                $parentId = isset($attributes['parent_id']) ? (int) $attributes['parent_id'] : null;

                if ($parentId !== null && (! array_key_exists($parentId, $parents)
                    || $this->createsCycle($category->id, $parentId, $parents))) {
                    throw ValidationException::withMessages(['parent_id' => 'Choose a valid parent outside this category’s branch.']);
                }

                $category->fill(['name' => $attributes['name'], 'parent_id' => $parentId])->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'This category name is already in use.']);
        }

        Cache::forget('catalog.categories');
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            $locked = Category::lockForUpdate()->findOrFail($category->id);

            if ($locked->children()->exists() || $locked->products()->exists()) {
                throw ValidationException::withMessages(['category' => 'Move child categories and products before deleting this category.']);
            }

            $locked->delete();
        });

        Cache::forget('catalog.categories');
    }

    private function createsCycle(?int $id, int $candidate, array $parents): bool
    {
        $seen = [];
        while ($candidate !== null) {
            if ($candidate === $id || isset($seen[$candidate])) {
                return true;
            }

            $seen[$candidate] = true;
            $candidate = $parents[$candidate] ?? null;
        }

        return false;
    }
}
