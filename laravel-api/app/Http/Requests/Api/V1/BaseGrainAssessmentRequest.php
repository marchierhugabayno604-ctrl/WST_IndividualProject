<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseGrainAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function mappedAttributes(array $otherAttributes = []): array
    {
        $attributeMap = array_merge([
            'data.attributes.riceVariety' => 'rice_variety',
            'data.attributes.sampleWeightKg' => 'sample_weight_kg',
            'data.attributes.harvestDate' => 'harvest_date',
            'data.attributes.originLocation' => 'origin_location',
            'data.attributes.imagePath' => 'image_path',
            'data.attributes.wholeGrainPercentage' => 'whole_grain_percentage',
            'data.attributes.brokenGrainPercentage' => 'broken_grain_percentage',
            'data.attributes.chalkyGrainPercentage' => 'chalky_grain_percentage',
            'data.attributes.discoloredGrainPercentage' => 'discolored_grain_percentage',
            'data.attributes.moistureContentPercentage' => 'moisture_content_percentage',
            'data.attributes.impurityPercentage' => 'impurity_percentage',
            'data.attributes.defectiveGrainPercentage' => 'defective_grain_percentage',
            'data.attributes.qualityGrade' => 'quality_grade',
            'data.attributes.status' => 'status',
            'data.relationships.user.data.id' => 'user_id',
        ], $otherAttributes);

        $attributes = [];
        foreach ($attributeMap as $key => $column) {
            if ($this->has($key)) {
                $attributes[$column] = $this->input($key);
            }
        }

        return $attributes;
    }

    public function messages(): array
    {
        return [
            'data.attributes.status.in' => 'The data.attributes.status value is invalid. Please use Pending, Assessed, Approved, or Rejected.',
            'data.attributes.qualityGrade.in' => 'The data.attributes.qualityGrade value is invalid. Please use Grade A, Grade B, Grade C, Substandard, or Rejected.',
        ];
    }
}
