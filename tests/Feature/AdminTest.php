<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
});

it('renders the control panel and catalog forms', function (string $url): void {
    $this->get($url)->assertOk();
})->with(['/admin', '/admin/categories', '/admin/categories/create', '/admin/products', '/admin/products/create', '/admin/orders']);

it('shows ten products and orders per page with bounded pagination', function (): void {
    Product::factory()->count(11)->create();
    Order::factory()->count(11)->create();
    foreach (['products', 'orders'] as $resource) {
        $first = $this->get("/admin/$resource?page=0")->assertOk()->viewData($resource);
        $last = $this->get("/admin/$resource?page=123")->assertOk()->viewData($resource);
        expect($first->count())->toBe(10)->and($last->count())->toBe(1)->and($last->currentPage())->toBe(2);
    }
});

it('invalidates the category cache on each change and prevents hierarchy cycles', function (): void {
    $parent = Category::factory()->create();
    $this->get('/')->assertOk();
    expect(Cache::has('catalog.categories'))->toBeTrue();
    $this->post('/admin/categories', ['name' => 'Devices', 'parent_id' => $parent->id])->assertRedirect('/admin/categories');
    expect(Cache::has('catalog.categories'))->toBeFalse();
    $child = $parent->children()->sole();
    $this->get("/admin/categories/{$child->id}/edit")->assertOk()->assertSee('Devices');
    $this->post('/admin/categories', ['name' => 'Devices'])->assertSessionHasErrors('name');
    $this->put("/admin/categories/{$parent->id}", ['name' => 'Root', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
    $this->delete("/admin/categories/{$parent->id}")->assertSessionHasErrors('category');
    $this->get('/')->assertSee('Devices');
    $this->put("/admin/categories/{$child->id}", ['name' => 'Phones'])->assertRedirect('/admin/categories');
    expect(Cache::has('catalog.categories'))->toBeFalse();
    $this->get('/')->assertSee('Phones');
    $this->delete("/admin/categories/{$child->id}")->assertRedirect('/admin/categories');
    expect(Cache::has('catalog.categories'))->toBeFalse();
    $this->assertModelMissing($child);
    Product::factory()->for($parent)->create();
    $this->delete("/admin/categories/{$parent->id}")->assertSessionHasErrors('category');
    $this->assertModelExists($parent);
});

it('creates, replaces and deletes managed product images', function (): void {
    $disk = Storage::fake('public');
    $fields = ['name' => 'Pen', 'sku' => 'PEN1', 'price' => '1.25', 'stock_quantity' => 2,
        'category_id' => Category::factory()->create()->id, 'is_active' => '1'];
    $this->post('/admin/products', $fields + ['image' => UploadedFile::fake()->image('pen.png')])->assertRedirect('/admin/products');
    $product = Product::sole();
    $path = str($product->image_url)->after('/storage/')->toString();
    $disk->assertExists($path);
    $this->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee('PEN1');
    $this->put("/admin/products/{$product->id}", [
        'name' => 'Blue Pen', 'image' => UploadedFile::fake()->image('blue.jpg'), 'version' => $product->version,
    ] + $fields)->assertRedirect('/admin/products');
    $disk->assertMissing($path);
    expect($product->refresh()->name)->toBe('Blue Pen')->and($product->version)->toBe(2);
    $replacement = str($product->image_url)->after('/storage/')->toString();
    $disk->assertExists($replacement);
    $this->put("/admin/products/{$product->id}", [
        'image' => UploadedFile::fake()->image('stale.jpg'), 'version' => 1,
    ] + $fields)->assertSessionHasErrors('version');
    expect($disk->allFiles())->toBe([$replacement])->and($product->fresh()->name)->toBe('Blue Pen');
    $this->delete("/admin/products/{$product->id}")->assertRedirect('/admin/products');
    $disk->assertMissing($replacement);
    $this->assertModelMissing($product);
});

it('preserves ordered products and their files', function (): void {
    $disk = Storage::fake('public');
    $path = UploadedFile::fake()->image('preserved.jpg')->store('products', 'public');
    $product = Product::factory()->create(['image_url' => '/storage/'.$path]);
    OrderItem::factory()->for($product)->create();
    $this->delete("/admin/products/{$product->id}")->assertSessionHasErrors('product');
    $this->assertModelExists($product);
    $disk->assertExists($path);
});

it('rejects duplicate SKU, missing categories, invalid fields and disguised files', function (): void {
    $product = Product::factory()->create();
    $this->post('/admin/products', [
        'name' => str_repeat('a', 101), 'price' => 0, 'sku' => $product->sku, 'stock_quantity' => -1,
        'category_id' => 999, 'image' => UploadedFile::fake()->createWithContent('image.png', 'invalid image data'),
    ])->assertSessionHasErrors(['name', 'price', 'sku', 'stock_quantity', 'category_id', 'image']);
    $this->post('/admin/products', ['price' => '1000000.01', 'stock_quantity' => 10001, 'sku' => str_repeat('b', 51)])
        ->assertSessionHasErrors(['price', 'stock_quantity', 'sku']);
    $this->assertDatabaseCount('products', 1);
});

it('shows order lines and permits only forward fulfillment transitions', function (): void {
    $item = OrderItem::factory()->create();
    $order = $item->order;
    $url = "/admin/orders/{$order->id}";
    $this->get($url)->assertOk()->assertSee($order->order_number)->assertSee($item->product->name);
    foreach ([99, 3, 4] as $invalid) {
        $this->patch("$url/status", ['status' => $invalid])->assertSessionHasErrors('status');
    }
    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
        $this->patch("$url/status", ['status' => (string) $status->value])->assertRedirect($url);
        expect($order->refresh()->status)->toBe($status);
    }
    $this->patch("$url/status", ['status' => 5])->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
});

it('restores inventory exactly once on admin cancellation', function (OrderStatus $status): void {
    $order = Order::factory()->create(compact('status'));
    $product = Product::factory()->create(['stock_quantity' => 0]);
    OrderItem::factory()->for($order)->for($product)->create(['quantity' => 4]);
    $url = "/admin/orders/{$order->id}/status";
    $this->patch($url, ['status' => 5])->assertSessionHasNoErrors();
    $this->patch($url, ['status' => 5])->assertSessionHasErrors('status');
    $this->patch($url, ['status' => 1])->assertSessionHasErrors('status');
    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)->and($product->fresh()->stock_quantity)->toBe(4);
})->with([OrderStatus::Pending, OrderStatus::Processing]);
