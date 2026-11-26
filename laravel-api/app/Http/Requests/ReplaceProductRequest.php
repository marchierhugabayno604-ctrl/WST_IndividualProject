<?php

namespace App\Http\Requests;

class ReplaceProductRequest extends BaseProductRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'in:active,inactive,A,C,H,X'],
        ];
    }
}
