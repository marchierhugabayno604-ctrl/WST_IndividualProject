<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Validation\Rule;

class StoreAiAnalysisRequest extends BaseAiAnalysisRequest
{
    public function rules(): array
    {
        $user = $this->user();
        $assessmentRule = Rule::exists('grain_assessments', 'id');

        // Least privilege: operators can only attach an AI analysis to their own grain assessment.
        if ($user !== null && ! $user->tokenCan(Abilities::CreateAiAnalysis)) {
            $assessmentRule = $assessmentRule->where('user_id', $user->getKey());
        }

        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.aiQualityGrade' => ['required', 'in:Grade A,Grade B,Grade C,Substandard,Rejected'],
            'data.attributes.confidenceScore' => ['required', 'numeric', 'min:0', 'max:100'],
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
            'data.relationships' => ['required', 'array'],
            'data.relationships.grainAssessment.data.id' => [
                'required',
                'integer',
                $assessmentRule,
                Rule::unique('ai_analyses', 'grain_assessment_id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'data.relationships.grainAssessment.data.id.unique' => 'An AI analysis already exists for this grain assessment. Use PUT or PATCH to update it.',
        ];
    }
}
