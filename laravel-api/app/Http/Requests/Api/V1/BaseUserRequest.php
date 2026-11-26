<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

abstract class BaseUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function mappedAttributes(array $otherAttributes = []): array
    {
        $map = array_merge([
            'data.attributes.name' => 'name',
            'data.attributes.email' => 'email',
            'data.attributes.isManager' => 'is_manager',
            'data.attributes.password' => 'password',
        ], $otherAttributes);
        $attributes = [];

        foreach ($map as $key => $column) {
            if ($this->has($key)) {
                $value = $this->input($key);
                $attributes[$column] = $column === 'password' ? Hash::make($value) : $value;
            }
        }

        return $attributes;
    }
}
