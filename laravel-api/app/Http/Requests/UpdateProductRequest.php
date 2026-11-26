<?php

namespace App\Http\Requests;

class UpdateProductRequest extends BaseProductRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', 'string', 'in:active,inactive,A,C,H,X'],
        ];
    }
}
