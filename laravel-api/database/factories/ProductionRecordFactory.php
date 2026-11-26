<?php

namespace Database\Factories;

use App\Models\MillingRecord;
use App\Models\ProductionRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionRecord>
 */
class ProductionRecordFactory extends Factory
{
    protected $model = ProductionRecord::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'milling_record_id' => MillingRecord::factory(),
            'production_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'total_output_kg' => fake()->randomFloat(3, 50, 1500),
            'rice_variety' => fake()->randomElement(['NSIC Rc222', 'NSIC Rc160', 'Dinorado', 'Sinandomeng']),
            'notes' => fake()->sentence(),
        ];
    }
}
