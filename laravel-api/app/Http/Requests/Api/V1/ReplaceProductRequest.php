<?php

namespace App\Http\Requests\Api\V1;

class ReplaceProductRequest extends BaseProductRequest
{
    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.product' => ['required', 'string', 'max:255'],
            'data.attributes.description' => ['required', 'string', 'max:10000'],
            'data.attributes.price' => ['required', 'numeric', 'min:0'],
            'data.attributes.status' => ['required', 'string', 'in:A,C,H,X,active,inactive'],
            'data.relationships' => ['required', 'array'],
            'data.relationships.user.data' => ['required', 'array'],
            'data.relationships.user.data.id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
