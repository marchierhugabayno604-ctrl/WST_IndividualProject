<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

class ReplaceMillingRecordRequest extends BaseMillingRecordRequest
{
    public function rules(): array
    {
        $millingRecord = $this->route('milling_record');

        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.batchNumber' => [
                'required',
                'string',
                'max:100',
                Rule::unique('milling_records', 'batch_number')->ignore($millingRecord),
            ],
            'data.attributes.millingDate' => ['required', 'date'],
            'data.attributes.riceInputKg' => ['required', 'numeric', 'min:0.001'],
            'data.attributes.milledOutputKg' => ['required', 'numeric', 'min:0'],
            'data.attributes.riceVariety' => ['required', 'string', 'max:255'],
            'data.attributes.notes' => ['present', 'nullable', 'string'],
            'data.attributes.status' => ['required', 'in:Pending,Completed,Cancelled'],
            'data.relationships' => ['required', 'array'],
            'data.relationships.user.data' => ['required', 'array'],
            'data.relationships.user.data.id' => ['required', 'integer', 'exists:users,id'],
            'data.relationships.grainAssessment.data.id' => ['sometimes', 'nullable', 'integer', 'exists:grain_assessments,id'],
        ];
    }
}
