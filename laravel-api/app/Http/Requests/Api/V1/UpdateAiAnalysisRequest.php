<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Validation\Rule;

class UpdateAiAnalysisRequest extends BaseAiAnalysisRequest
{
    public function rules(): array
    {
        $aiAnalysis = $this->route('ai_analysis');

        $rules = [
            'data' => ['sometimes', 'array'],
            'data.attributes' => ['sometimes', 'array'],
            'data.attributes.aiQualityGrade' => ['sometimes', 'in:Grade A,Grade B,Grade C,Substandard,Rejected'],
            'data.attributes.confidenceScore' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'data.attributes.detectedDefects' => ['sometimes', 'nullable', 'array'],
            'data.attributes.detectedDefects.*' => ['string', 'max:100'],
            'data.attributes.gradeDistribution' => ['sometimes', 'nullable', 'array'],
            'data.attributes.millingRecommendation' => [
                'sometimes',
                'nullable',
                'in:Full Milling,Partial Milling,Whitening Only,Reject - Not Suitable for Milling',
            ],
            'data.attributes.expectedMillingRecoveryPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.aiNotes' => ['sometimes', 'nullable', 'string'],
            // Reassigning parent grain assessment is denied by default.
            'data.relationships.grainAssessment.data.id' => ['prohibited'],
        ];

        if ($this->user()?->tokenCan(Abilities::UpdateAiAnalysis)) {
            $rules['data.relationships.grainAssessment.data.id'] = [
                'sometimes',
                'integer',
                'exists:grain_assessments,id',
                Rule::unique('ai_analyses', 'grain_assessment_id')->ignore($aiAnalysis),
            ];
        }

        return $rules;
    }
}
