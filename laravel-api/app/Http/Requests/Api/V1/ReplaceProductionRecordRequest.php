<?php

namespace App\Http\Requests\Api\V1;

class ReplaceProductionRecordRequest extends BaseProductionRecordRequest
{
    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.productionDate' => ['required', 'date'],
            'data.attributes.totalOutputKg' => ['required', 'numeric', 'min:0.001'],
            'data.attributes.riceVariety' => ['required', 'string', 'max:255'],
            'data.attributes.notes' => ['present', 'nullable', 'string'],
            'data.relationships' => ['required', 'array'],
            'data.relationships.user.data' => ['required', 'array'],
            'data.relationships.user.data.id' => ['required', 'integer', 'exists:users,id'],
            'data.relationships.millingRecord.data.id' => ['sometimes', 'nullable', 'integer', 'exists:milling_records,id'],
        ];
    }
}
