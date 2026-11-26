<?php

namespace App\Http\Requests\Api\V1;

class ReplaceGrainAssessmentRequest extends BaseGrainAssessmentRequest
{
    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.riceVariety' => ['required', 'string', 'max:255'],
            'data.attributes.sampleWeightKg' => ['required', 'numeric', 'min:0.001'],
            'data.attributes.harvestDate' => ['required', 'date'],
            'data.attributes.originLocation' => ['required', 'string', 'max:255'],
            'data.attributes.imagePath' => ['present', 'nullable', 'string', 'max:500'],
            'data.attributes.wholeGrainPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.brokenGrainPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.chalkyGrainPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.discoloredGrainPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.moistureContentPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.impurityPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.defectiveGrainPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'data.attributes.qualityGrade' => ['required', 'in:Grade A,Grade B,Grade C,Substandard,Rejected'],
            'data.attributes.status' => ['required', 'in:Pending,Assessed,Approved,Rejected'],
            'data.relationships' => ['required', 'array'],
            'data.relationships.user.data' => ['required', 'array'],
            'data.relationships.user.data.id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
