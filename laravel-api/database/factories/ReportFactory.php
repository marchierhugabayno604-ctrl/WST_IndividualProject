<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        return [
            'generated_by' => User::factory(),
            'report_type' => fake()->randomElement([
                'grain_quality',
                'ai_analysis',
                'milling_performance',
                'production_analytics',
                'full_summary',
            ]),
            'start_date' => now()->subDays(30)->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
            'report_data' => ['summary' => 'Generated snapshot'],
            'generated_at' => now(),
        ];
    }
}
