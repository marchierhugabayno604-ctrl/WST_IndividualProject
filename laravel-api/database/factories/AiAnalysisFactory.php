<?php

namespace Database\Factories;

use App\Models\AiAnalysis;
use App\Models\GrainAssessment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiAnalysis>
 */
class AiAnalysisFactory extends Factory
{
    protected $model = AiAnalysis::class;

    public function definition(): array
    {
        return [
            'grain_assessment_id' => GrainAssessment::factory(),
            'ai_quality_grade' => fake()->randomElement(['Grade A', 'Grade B', 'Grade C', 'Substandard', 'Rejected']),
            'confidence_score' => fake()->randomFloat(2, 70, 99.9),
            'detected_defects' => fake()->randomElements(['chalky', 'broken', 'discolored', 'immature', 'foreign_matter'], 2),
            'grade_distribution' => [
                'Grade A' => 65.0,
                'Grade B' => 25.0,
                'Grade C' => 10.0,
            ],
            'milling_recommendation' => fake()->randomElement([
                'Full Milling',
                'Partial Milling',
                'Whitening Only',
                'Reject - Not Suitable for Milling',
            ]),
            'expected_milling_recovery_percentage' => fake()->randomFloat(2, 55, 72),
            'ai_notes' => fake()->sentence(),
        ];
    }
}
