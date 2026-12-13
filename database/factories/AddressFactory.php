<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Address> */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'country' => 'Egypt',
            'city' => fake()->randomElement(['Cairo', 'Alexandria', 'Giza']),
            'street' => fake()->streetAddress(),
            'zip' => fake()->numerify('#####'),
            'is_default' => false,
        ];
    }
}
