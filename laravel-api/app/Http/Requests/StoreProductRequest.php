<?php

namespace App\Http\Requests;

class StoreProductRequest extends BaseProductRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'string', 'in:active,inactive,A,C,H,X'],
        ];
    }
}
