<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderItem> */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'unit_price' => '100.00',
            'quantity' => 1,
            'line_total' => fn (array $attributes): string => bcmul((string) $attributes['unit_price'], (string) $attributes['quantity'], 2),
        ];
    }
}
