<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseProductionRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function mappedAttributes(array $otherAttributes = []): array
    {
        $attributeMap = array_merge([
            'data.attributes.productionDate' => 'production_date',
            'data.attributes.totalOutputKg' => 'total_output_kg',
            'data.attributes.riceVariety' => 'rice_variety',
            'data.attributes.notes' => 'notes',
            'data.relationships.user.data.id' => 'user_id',
            'data.relationships.millingRecord.data.id' => 'milling_record_id',
        ], $otherAttributes);

        $attributes = [];
        foreach ($attributeMap as $key => $column) {
            if ($this->has($key)) {
                $attributes[$column] = $this->input($key);
            }
        }

        return $attributes;
    }
}
