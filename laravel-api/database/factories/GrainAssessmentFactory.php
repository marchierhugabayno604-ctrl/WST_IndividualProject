<?php

namespace Database\Factories;

use App\Models\GrainAssessment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrainAssessment>
 */
class GrainAssessmentFactory extends Factory
{
    protected $model = GrainAssessment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'rice_variety' => fake()->randomElement(['NSIC Rc222', 'NSIC Rc160', 'Dinorado', 'Sinandomeng', 'Jasmine']),
            'sample_weight_kg' => fake()->randomFloat(3, 0.5, 25.0),
            'harvest_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'origin_location' => fake()->city(),
            'image_path' => 'uploads/grains/'.fake()->uuid().'.jpg',
            'whole_grain_percentage' => fake()->randomFloat(2, 60, 95),
            'broken_grain_percentage' => fake()->randomFloat(2, 1, 20),
            'chalky_grain_percentage' => fake()->randomFloat(2, 0.5, 10),
            'discolored_grain_percentage' => fake()->randomFloat(2, 0.2, 5),
            'moisture_content_percentage' => fake()->randomFloat(2, 11, 16),
            'impurity_percentage' => fake()->randomFloat(2, 0.1, 3),
            'defective_grain_percentage' => fake()->randomFloat(2, 0.5, 8),
            'quality_grade' => fake()->randomElement(['Grade A', 'Grade B', 'Grade C', 'Substandard', 'Rejected']),
            'status' => fake()->randomElement(['Pending', 'Assessed', 'Approved', 'Rejected']),
        ];
    }
}
