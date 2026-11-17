<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductionRecordRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'milling_record_id' => ['nullable', 'exists:milling_records,id'],
            'production_date'   => ['required', 'date'],
            'total_output_kg'   => ['required', 'numeric', 'min:0.001'],
            'rice_variety'      => ['nullable', 'string', 'max:255'],
            'notes'             => ['nullable', 'string'],
        ];
    }
}
