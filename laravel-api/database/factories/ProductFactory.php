<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            // Three random words as the product name
            'product' => fake()->words(3, true),
            // A random paragraph as the description
            'description' => fake()->paragraph(),
            // One of the four allowed status codes
            'status' => fake()->randomElement(['A', 'C', 'H', 'X']),
            // Creates a user for the product unless one is supplied (see recycle() below)
            'user_id' => User::factory(),
            // Existing products require a price column.
            'price' => fake()->randomFloat(2, 1, 5000),
        ];
    }
}
