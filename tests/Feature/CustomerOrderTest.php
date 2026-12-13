<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('maintains one default address, safe returns and shipping fields', function (): void {
    $this->actingAs($user = User::factory()->create());
    $fields = ['country' => 'Egypt', 'city' => 'Cairo', 'street' => 'Old Town', 'zip' => '01234'];
    $this->get('/addresses/create')->assertOk();
    $this->post('/addresses', $fields + ['return_url' => '/checkout'])->assertRedirect('/checkout');
    $first = $user->addresses()->sole();
    expect($first->is_default)->toBeTrue();
    $this->get('/addresses')->assertOk()->assertSee('Old Town');
    $this->get("/addresses/{$first->id}/edit")->assertOk()->assertSee('01234');
    $this->post('/addresses', $fields + ['is_default' => 1, 'return_url' => 'https://example.com'])->assertRedirect('/addresses');
    $second = $user->addresses()->where('is_default', true)->sole();
    expect($first->refresh()->is_default)->toBeFalse();
    $this->put("/addresses/{$second->id}", ['street' => 'New Town'] + $fields)->assertSessionHasNoErrors();
    expect($second->refresh()->street)->toBe('New Town');
    $this->delete("/addresses/{$second->id}")->assertRedirect('/addresses');
    expect($first->refresh()->is_default)->toBeTrue();
});

it('validates every required address field and length', function (): void {
    $this->actingAs(User::factory()->create());
    $fields = ['country' => 50, 'city' => 50, 'street' => 100, 'zip' => 20];
    $this->post('/addresses')->assertSessionHasErrors(array_keys($fields));
    $this->post('/addresses', array_map(fn (int $max): string => str_repeat('x', $max + 1), $fields))->assertSessionHasErrors(array_keys($fields));
});

it('prevents edits and deletion that would alter historical shipping data', function (): void {
    $order = Order::factory()->create();
    $address = $order->shippingAddress;
    $this->actingAs($order->user);
    $this->put("/addresses/{$address->id}", ['street' => 'Changed'] + $address->toArray())->assertSessionHasErrors('street');
    $this->delete("/addresses/{$address->id}")->assertSessionHasErrors('address');
    expect($address->fresh()->street)->toBe($address->street);
});

it('blocks cross-account address, order and checkout operations', function (): void {
    $order = Order::factory()->create();
    $address = $order->shippingAddress;
    $this->actingAs(User::factory()->create());
    $this->get('/addresses')->assertOk()->assertDontSee($address->street);
    $this->get("/addresses/{$address->id}/edit")->assertForbidden();
    $this->put("/addresses/{$address->id}", $address->toArray())->assertForbidden();
    $this->delete("/addresses/{$address->id}")->assertForbidden();
    $this->get('/orders')->assertOk()->assertDontSee($order->order_number);
    $this->get("/orders/{$order->id}")->assertNotFound();
    $this->patch("/orders/{$order->id}/cancel")->assertForbidden();
    $product = Product::factory()->create();
    $this->post("/cart/{$product->id}")->assertRedirect('/cart');
    $this->post('/checkout', ['shipping_address_id' => $address->id])->assertSessionHasErrors('shipping_address_id');
    expect($order->fresh()->status)->toBe(OrderStatus::Pending)->and(Order::count())->toBe(1);
});

it('redirects empty carts to the catalog on both checkout endpoints', function (): void {
    $this->actingAs(User::factory()->create());
    $this->get('/checkout')->assertRedirect('/');
    $this->post('/checkout')->assertRedirect('/');
});

it('refreshes review prices, recomputes exact totals on submit and restores once on cancellation', function (): void {
    $address = Address::factory()->create();
    $this->actingAs($address->user);
    $product = Product::factory()->create(['price' => '9.10', 'stock_quantity' => 3]);
    $this->post("/cart/{$product->id}", ['quantity' => 3])->assertRedirect('/cart');
    $product->update(['price' => '9.11']);
    $this->get('/checkout')->assertOk()->assertSee('prices were updated')->assertViewHas('total', '27.33')
        ->assertSessionHas("cart.{$product->id}.price", '9.11');
    $product->update(['price' => '9.12']);
    $this->post('/checkout', ['shipping_address_id' => $address->id, 'total_amount' => 1, 'status' => 4])
        ->assertRedirect('/orders')->assertSessionMissing('cart');
    $order = Order::sole();
    $item = $order->items()->sole();
    expect($order->order_number)->toMatch('/^ORD-[0-9A-F]{6}$/')
        ->and($order->total_amount)->toBe('27.36')->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->shipping_address_id)->toBe($address->id)->and($order->order_date->timezoneName)->toBe('UTC')
        ->and($item->line_total)->toBe('27.36')->and($item->quantity)->toBe(3)
        ->and($product->refresh()->stock_quantity)->toBe(0)->and($product->version)->toBe(2);
    $product->update(['price' => '30.00']);
    expect($item->fresh()->unit_price)->toBe('9.12');
    $this->get('/orders')->assertOk()->assertSee($order->order_number);
    $this->get("/orders/{$order->id}")->assertOk()->assertSee($order->order_number)->assertSee($product->name);
    $this->patch("/orders/{$order->id}/cancel")->assertRedirect('/orders');
    $this->patch("/orders/{$order->id}/cancel")->assertSessionHasErrors('status');
    expect($product->refresh()->stock_quantity)->toBe(3)->and($product->version)->toBe(3)
        ->and($order->refresh()->status)->toBe(OrderStatus::Cancelled);
});

it('rolls back stock, order and lines and retains the cart on checkout failure', function (string $failure): void {
    $address = Address::factory()->create();
    $this->actingAs($address->user);
    [$first, $second] = Product::factory()->count(2)->create(['stock_quantity' => 2]);
    foreach ([$first, $second] as $product) {
        $this->post("/cart/{$product->id}", ['quantity' => 2])->assertRedirect('/cart');
    }
    match ($failure) {
        'stock' => $second->update(['stock_quantity' => 1]),
        'inactive' => $second->update(['is_active' => false]),
        'deleted' => $second->delete(),
        'write failure' => DB::statement("CREATE TRIGGER reject_line BEFORE INSERT ON order_items BEGIN SELECT RAISE(ABORT, 'conflict'); END"),
    };
    $this->post('/checkout', ['shipping_address_id' => $address->id])->assertSessionHasErrors('cart')->assertSessionHas('cart');
    expect($first->refresh()->stock_quantity)->toBe(2)->and($first->version)->toBe(1);
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('order_items', 0);
})->with(['stock', 'inactive', 'deleted', 'write failure']);

it('rolls back a cancellation when inventory restoration fails', function (): void {
    $item = OrderItem::factory()->create();
    $order = $item->order;
    DB::statement("CREATE TRIGGER reject_restore BEFORE UPDATE ON products BEGIN SELECT RAISE(ABORT, 'conflict'); END");
    $this->actingAs($order->user)->patch("/orders/{$order->id}/cancel")->assertSessionHasErrors('status');
    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('only allows customer cancellation while pending', function (OrderStatus $status): void {
    $order = Order::factory()->create(compact('status'));
    $this->actingAs($order->user)->patch("/orders/{$order->id}/cancel")->assertSessionHasErrors('status');
    expect($order->fresh()->status)->toBe($status);
})->with([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled]);
