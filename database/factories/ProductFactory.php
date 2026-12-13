<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'sku' => fake()->unique()->bothify('SKU-????-####'),
            'price' => fake()->randomFloat(2, 1, 10000),
            'stock_quantity' => fake()->numberBetween(1, 100),
            'is_active' => true,
            'description' => fake()->sentence(),
            'image_url' => Product::DEFAULT_IMAGE,
            'version' => 1,
        ];
    }
}
