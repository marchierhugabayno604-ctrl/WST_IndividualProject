<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;

class StoreProductionRecordRequest extends BaseProductionRecordRequest
{
    public function rules(): array
    {
        $userIdAttribute = $this->routeIs('v1.users.production-records.store')
            ? 'user'
            : 'data.relationships.user.data.id';

        $rules = [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.productionDate' => ['required', 'date'],
            'data.attributes.totalOutputKg' => ['required', 'numeric', 'min:0.001'],
            'data.attributes.riceVariety' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
            'data.relationships.millingRecord.data.id' => ['sometimes', 'nullable', 'integer', 'exists:milling_records,id'],
            $userIdAttribute => ['required', 'integer', 'exists:users,id'],
        ];

        $user = $this->user();
        if ($user !== null && ! $user->tokenCan(Abilities::CreateProductionRecord)) {
            $rules[$userIdAttribute][] = 'size:'.$user->getKey();
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('v1.users.production-records.store')) {
            $this->merge(['user' => $this->route('user')->getKey()]);
        }
    }
}
