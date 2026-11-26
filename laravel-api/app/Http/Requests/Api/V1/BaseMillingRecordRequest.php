<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseMillingRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function mappedAttributes(array $otherAttributes = []): array
    {
        $attributeMap = array_merge([
            'data.attributes.batchNumber' => 'batch_number',
            'data.attributes.millingDate' => 'milling_date',
            'data.attributes.riceInputKg' => 'rice_input_kg',
            'data.attributes.milledOutputKg' => 'milled_output_kg',
            'data.attributes.riceVariety' => 'rice_variety',
            'data.attributes.notes' => 'notes',
            'data.attributes.status' => 'status',
            'data.relationships.user.data.id' => 'user_id',
            'data.relationships.grainAssessment.data.id' => 'grain_assessment_id',
        ], $otherAttributes);

        $attributes = [];
        foreach ($attributeMap as $key => $column) {
            if ($this->has($key)) {
                $attributes[$column] = $this->input($key);
            }
        }

        return $attributes;
    }

    public function messages(): array
    {
        return [
            'data.attributes.status.in' => 'The data.attributes.status value is invalid. Please use Pending, Completed, or Cancelled.',
        ];
    }
}
