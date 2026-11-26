<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;

class StoreGrainAssessmentRequest extends BaseGrainAssessmentRequest
{
    public function rules(): array
    {
        $userIdAttribute = $this->routeIs('v1.users.grain-assessments.store')
            ? 'user'
            : 'data.relationships.user.data.id';

        $rules = [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.riceVariety' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.sampleWeightKg' => ['required', 'numeric', 'min:0.001'],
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
            'data.attributes.status' => ['sometimes', 'nullable', 'in:Pending,Assessed,Approved,Rejected'],
            $userIdAttribute => ['required', 'integer', 'exists:users,id'],
        ];

        // Principle of Least Privilege: regular operators may only create records for themselves.
        $user = $this->user();
        if ($user !== null && ! $user->tokenCan(Abilities::CreateGrainAssessment)) {
            $rules[$userIdAttribute][] = 'size:'.$user->getKey();
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('v1.users.grain-assessments.store')) {
            $this->merge(['user' => $this->route('user')->getKey()]);
        }
    }
}
