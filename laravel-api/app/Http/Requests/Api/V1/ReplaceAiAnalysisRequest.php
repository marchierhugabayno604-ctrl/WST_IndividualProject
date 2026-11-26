<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

class ReplaceAiAnalysisRequest extends BaseAiAnalysisRequest
{
    public function rules(): array
    {
        $aiAnalysis = $this->route('ai_analysis');

        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.aiQualityGrade' => ['required', 'in:Grade A,Grade B,Grade C,Substandard,Rejected'],
            'data.attributes.confidenceScore' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.detectedDefects' => ['present', 'nullable', 'array'],
            'data.attributes.detectedDefects.*' => ['string', 'max:100'],
            'data.attributes.gradeDistribution' => ['present', 'nullable', 'array'],
            'data.attributes.millingRecommendation' => [
                'required',
                'in:Full Milling,Partial Milling,Whitening Only,Reject - Not Suitable for Milling',
            ],
            'data.attributes.expectedMillingRecoveryPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.aiNotes' => ['present', 'nullable', 'string'],
            'data.relationships' => ['required', 'array'],
            'data.relationships.grainAssessment.data' => ['required', 'array'],
            'data.relationships.grainAssessment.data.id' => [
                'required',
                'integer',
                'exists:grain_assessments,id',
                Rule::unique('ai_analyses', 'grain_assessment_id')->ignore($aiAnalysis),
            ],
        ];
    }
}
