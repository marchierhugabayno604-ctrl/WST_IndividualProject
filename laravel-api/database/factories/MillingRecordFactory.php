<?php

namespace Database\Factories;

use App\Models\GrainAssessment;
use App\Models\MillingRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MillingRecord>
 */
class MillingRecordFactory extends Factory
{
    protected $model = MillingRecord::class;

    public function definition(): array
    {
        $input = fake()->randomFloat(3, 100, 2000);
        $output = round($input * fake()->randomFloat(3, 0.50, 0.72), 3);

        return [
            'user_id' => User::factory(),
            'grain_assessment_id' => GrainAssessment::factory(),
            'batch_number' => 'BATCH-'.strtoupper(fake()->unique()->bothify('####-??')),
            'milling_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'rice_input_kg' => $input,
            'milled_output_kg' => $output,
            'milling_recovery_rate' => round(($output / $input) * 100, 2),
            'rice_variety' => fake()->randomElement(['NSIC Rc222', 'NSIC Rc160', 'Dinorado', 'Sinandomeng']),
            'notes' => fake()->sentence(),
            'status' => fake()->randomElement(['Pending', 'Completed', 'Cancelled']),
        ];
    }
}
