<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;

class UpdateGrainAssessmentRequest extends BaseGrainAssessmentRequest
{
    public function rules(): array
    {
        $rules = [
            'data' => ['sometimes', 'array'],
            'data.attributes' => ['sometimes', 'array'],
            'data.attributes.riceVariety' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.sampleWeightKg' => ['sometimes', 'numeric', 'min:0.001'],
            'data.attributes.harvestDate' => ['sometimes', 'nullable', 'date'],
            'data.attributes.originLocation' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.imagePath' => ['sometimes', 'nullable', 'string', 'max:500'],
            'data.attributes.wholeGrainPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.brokenGrainPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.chalkyGrainPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.discoloredGrainPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.moistureContentPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.impurityPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.defectiveGrainPercentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'data.attributes.qualityGrade' => ['sometimes', 'nullable', 'in:Grade A,Grade B,Grade C,Substandard,Rejected'],
            'data.attributes.status' => ['sometimes', 'in:Pending,Assessed,Approved,Rejected'],
            // Changing ownership is denied by default.
            'data.relationships.user.data.id' => ['prohibited'],
        ];

        if ($this->user()?->tokenCan(Abilities::UpdateGrainAssessment)) {
            $rules['data.relationships.user.data.id'] = ['sometimes', 'integer', 'exists:users,id'];
        }

        return $rules;
    }
}
