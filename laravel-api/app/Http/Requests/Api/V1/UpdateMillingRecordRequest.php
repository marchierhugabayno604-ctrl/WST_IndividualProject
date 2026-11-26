<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Validation\Rule;

class UpdateMillingRecordRequest extends BaseMillingRecordRequest
{
    public function rules(): array
    {
        $millingRecord = $this->route('milling_record');

        $rules = [
            'data' => ['sometimes', 'array'],
            'data.attributes' => ['sometimes', 'array'],
            'data.attributes.batchNumber' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('milling_records', 'batch_number')->ignore($millingRecord),
            ],
            'data.attributes.millingDate' => ['sometimes', 'date'],
            'data.attributes.riceInputKg' => ['sometimes', 'numeric', 'min:0.001'],
            'data.attributes.milledOutputKg' => ['sometimes', 'numeric', 'min:0'],
            'data.attributes.riceVariety' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
            'data.attributes.status' => ['sometimes', 'in:Pending,Completed,Cancelled'],
            'data.relationships.grainAssessment.data.id' => ['sometimes', 'nullable', 'integer', 'exists:grain_assessments,id'],
            // Changing ownership is denied by default.
            'data.relationships.user.data.id' => ['prohibited'],
        ];

        if ($this->user()?->tokenCan(Abilities::UpdateMillingRecord)) {
            $rules['data.relationships.user.data.id'] = ['sometimes', 'integer', 'exists:users,id'];
        }

        return $rules;
    }
}
