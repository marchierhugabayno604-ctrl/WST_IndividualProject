<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;

class StoreMillingRecordRequest extends BaseMillingRecordRequest
{
    public function rules(): array
    {
        $userIdAttribute = $this->routeIs('v1.users.milling-records.store')
            ? 'user'
            : 'data.relationships.user.data.id';

        $rules = [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.batchNumber' => ['required', 'string', 'max:100', 'unique:milling_records,batch_number'],
            'data.attributes.millingDate' => ['required', 'date'],
            'data.attributes.riceInputKg' => ['required', 'numeric', 'min:0.001'],
            'data.attributes.milledOutputKg' => ['required', 'numeric', 'min:0'],
            'data.attributes.riceVariety' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
            'data.attributes.status' => ['sometimes', 'nullable', 'in:Pending,Completed,Cancelled'],
            'data.relationships.grainAssessment.data.id' => ['sometimes', 'nullable', 'integer', 'exists:grain_assessments,id'],
            $userIdAttribute => ['required', 'integer', 'exists:users,id'],
        ];

        $user = $this->user();
        if ($user !== null && ! $user->tokenCan(Abilities::CreateMillingRecord)) {
            $rules[$userIdAttribute][] = 'size:'.$user->getKey();
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('v1.users.milling-records.store')) {
            $this->merge(['user' => $this->route('user')->getKey()]);
        }
    }
}
