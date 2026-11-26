<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Convert JSON:API fields to the existing products table columns. */
    public function mappedAttributes(array $otherAttributes = []): array
    {
        $attributeMap = array_merge([
            'data.attributes.product' => 'name',
            'data.attributes.description' => 'description',
            'data.attributes.price' => 'price',
            'data.attributes.status' => 'status',
            'data.relationships.user.data.id' => 'user_id',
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
            'data.attributes.status.in' => 'The data.attributes.status value is invalid. Please use A, C, H, or X.',
        ];
    }
}
