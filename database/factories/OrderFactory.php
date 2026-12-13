<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'shipping_address_id' => fn (array $attributes): int => Address::factory()->create(['user_id' => $attributes['user_id']])->id,
            'order_number' => 'ORD-'.strtoupper(bin2hex(random_bytes(3))),
            'order_date' => now(),
            'status' => OrderStatus::Pending,
            'total_amount' => '100.00',
        ];
    }
}
