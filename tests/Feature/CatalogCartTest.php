<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

it('searches names and descriptions inside a category while excluding inactive products', function (): void {
    $category = Category::factory()->create();
    $one = Product::factory()->for($category)->create(['name' => 'Travel bag']);
    $two = Product::factory()->for($category)->create(['description' => 'Ready for travel']);
    Product::factory()->for($category)->inactive()->create(['name' => 'Travel mug']);
    Product::factory()->create(['name' => 'Travel kit']);
    $response = $this->get('/?q=%20travel%20&category_id='.$category->id)->assertOk();
    expect($response->viewData('products')->getCollection()->modelKeys())->toBe([$two->id, $one->id]);
});

it('orders the catalog', function (string $sort, string $first): void {
    Product::factory()->create(['name' => 'Alpha', 'price' => 10, 'created_at' => now()]);
    Product::factory()->create(['name' => 'Beta', 'price' => 30, 'created_at' => now()->subDay()]);
    $products = $this->get('/?sort='.$sort)->assertOk()->viewData('products');
    expect($products->first()->name)->toBe($first);
})->with([
    ['', 'Beta'], ['price_asc', 'Alpha'], ['price_desc', 'Beta'], ['name_asc', 'Alpha'],
    ['date_asc', 'Beta'], ['date_desc', 'Alpha'],
]);

it('clamps page boundaries and preserves search when paging', function (): void {
    Product::factory()->count(8)->create(['name' => 'Camera']);
    $products = $this->get('/?q=Camera&page=-1')->assertOk()->viewData('products');
    expect($products->count())->toBe(6)->and($products->nextPageUrl())->toContain('q=Camera');
    $last = $this->get('/?page=999')->assertOk()->viewData('products');
    expect($last->currentPage())->toBe(2)->and($last->count())->toBe(2);
});

it('reads categories on the second request with serialized database cache', function (): void {
    config(['cache.default' => 'database']);
    $category = Category::factory()->create();
    $this->get('/')->assertOk()->assertSee($category->name);
    expect(Cache::has('catalog.categories'))->toBeTrue();
    $original = $category->name;
    $category->update(['name' => 'Changed directly']);
    $this->get('/')->assertOk()->assertSee($original)->assertDontSee('Changed directly');
});

it('renders lazy catalog images and product details and hides inactive products', function (): void {
    $product = Product::factory()->create();
    $this->get('/')->assertOk()->assertSee('loading="lazy"', false)->assertSee('EGP');
    $this->get("/products/{$product->id}")->assertOk()->assertSee($product->name);
    $product->update(['is_active' => false]);
    $this->get("/products/{$product->id}")->assertNotFound();
    $this->post("/cart/{$product->id}")->assertNotFound();
    $this->post('/cart/99999')->assertNotFound();
});

it('merges, updates and removes session lines including unavailable items', function (): void {
    $product = Product::factory()->create(['stock_quantity' => 3, 'price' => '10.15']);
    $url = "/cart/{$product->id}";
    $this->get('/cart')->assertOk()->assertViewHas('items', []);
    $this->post($url)->assertRedirect('/cart');
    $this->post($url, ['quantity' => 2])->assertSessionHas("cart.{$product->id}.quantity", 3);
    $this->get('/cart')->assertOk()->assertViewHas('total', '30.45');
    $this->post($url)->assertSessionHasErrors('quantity')->assertSessionHas("cart.{$product->id}.quantity", 3);
    $this->patch($url, ['quantity' => 2])->assertSessionHas("cart.{$product->id}.quantity", 2);
    $product->delete();
    $this->get('/cart')->assertOk()->assertSee('Unavailable product');
    $this->delete($url)->assertRedirect('/cart')->assertSessionMissing("cart.{$product->id}");
});

it('rejects invalid cart quantities without mutation', function (int|float $quantity): void {
    $product = Product::factory()->create(['stock_quantity' => 3]);
    $url = "/cart/{$product->id}";
    $this->post($url, compact('quantity'))->assertSessionHasErrors('quantity')->assertSessionMissing('cart');
    $this->post($url)->assertRedirect('/cart');
    $this->patch($url, compact('quantity'))->assertSessionHasErrors('quantity')->assertSessionHas("cart.{$product->id}.quantity", 1);
})->with([0, -1, 1.5, 4]);
