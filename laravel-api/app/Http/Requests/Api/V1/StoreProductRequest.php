<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;

class StoreProductRequest extends BaseProductRequest
{
    public function rules(): array
    {
        $userIdAttribute = $this->routeIs('users.products.store')
            ? 'user'
            : 'data.relationships.user.data.id';

        $rules = [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.product' => ['required', 'string', 'max:255'],
            'data.attributes.description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'data.attributes.price' => ['required', 'numeric', 'min:0'],
            'data.attributes.status' => ['required', 'string', 'in:A,C,H,X,active,inactive'],
            $userIdAttribute => ['required', 'integer', 'exists:users,id'],
        ];

        $user = $this->user();
        if ($user !== null && ! $user->tokenCan(Abilities::CreateProduct)) {
            $rules[$userIdAttribute][] = 'size:'.$user->getKey();
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('users.products.store')) {
            $this->merge(['user' => $this->route('user')->getKey()]);
        }
    }
}
