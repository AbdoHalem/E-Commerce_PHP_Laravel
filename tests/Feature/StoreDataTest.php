<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

it('seeds one configured admin and a repeatable catalog hierarchy', function (): void {
    config(['store.admin_email' => 'admin@example.com', 'store.admin_password' => 'Safe-Example-42']);
    $this->seed();
    $this->seed();
    expect(User::sole()->isAdmin())->toBeTrue()
        ->and(Category::count())->toBe(5)->and(Product::count())->toBe(6)
        ->and(Category::whereName('Laptops')->sole()->parent->name)->toBe('Electronics');
    foreach (Product::all() as $product) {
        expect(public_path($product->image_url))->toBeFile();
    }
});

it('enforces SKU uniqueness at the database layer', function (): void {
    $product = Product::factory()->create();
    Product::factory()->create(['sku' => $product->sku]);
})->throws(UniqueConstraintViolationException::class);
