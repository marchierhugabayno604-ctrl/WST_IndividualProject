<?php

namespace App\Http\Requests\Api\V1;

class UpdateProductRequest extends BaseProductRequest
{
    public function rules(): array
    {
        return [
            'data' => ['sometimes', 'array'],
            'data.attributes' => ['sometimes', 'array'],
            'data.attributes.product' => ['sometimes', 'string', 'max:255'],
            'data.attributes.description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'data.attributes.price' => ['sometimes', 'numeric', 'min:0'],
            'data.attributes.status' => ['sometimes', 'string', 'in:A,C,H,X,active,inactive'],
            'data.relationships.user.data.id' => ['sometimes', 'integer', 'exists:users,id'],
        ];
    }
}
