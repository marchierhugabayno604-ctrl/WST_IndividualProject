<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseAiAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function mappedAttributes(array $otherAttributes = []): array
    {
        $attributeMap = array_merge([
            'data.attributes.aiQualityGrade' => 'ai_quality_grade',
            'data.attributes.confidenceScore' => 'confidence_score',
            'data.attributes.detectedDefects' => 'detected_defects',
            'data.attributes.gradeDistribution' => 'grade_distribution',
            'data.attributes.millingRecommendation' => 'milling_recommendation',
            'data.attributes.expectedMillingRecoveryPercentage' => 'expected_milling_recovery_percentage',
            'data.attributes.aiNotes' => 'ai_notes',
            'data.relationships.grainAssessment.data.id' => 'grain_assessment_id',
        ], $otherAttributes);

        $attributes = [];
        foreach ($attributeMap as $key => $column) {
            if ($this->has($key)) {
                $attributes[$column] = $this->input($key);
            }
        }

        return $attributes;
    }
}
