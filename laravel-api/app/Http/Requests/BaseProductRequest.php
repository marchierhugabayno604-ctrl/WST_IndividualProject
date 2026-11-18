<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function mappedAttributes(): array
    {
        return $this->safe()->only(['name', 'description', 'price', 'status']);
    }
}
