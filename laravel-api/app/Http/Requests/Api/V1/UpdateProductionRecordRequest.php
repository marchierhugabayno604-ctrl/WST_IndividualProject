<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;

class UpdateProductionRecordRequest extends BaseProductionRecordRequest
{
    public function rules(): array
    {
        $rules = [
            'data' => ['sometimes', 'array'],
            'data.attributes' => ['sometimes', 'array'],
            'data.attributes.productionDate' => ['sometimes', 'date'],
            'data.attributes.totalOutputKg' => ['sometimes', 'numeric', 'min:0.001'],
            'data.attributes.riceVariety' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
            'data.relationships.millingRecord.data.id' => ['sometimes', 'nullable', 'integer', 'exists:milling_records,id'],
            // Changing ownership is denied by default.
            'data.relationships.user.data.id' => ['prohibited'],
        ];

        if ($this->user()?->tokenCan(Abilities::UpdateProductionRecord)) {
            $rules['data.relationships.user.data.id'] = ['sometimes', 'integer', 'exists:users,id'];
        }

        return $rules;
    }
}
