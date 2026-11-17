<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMillingRecordRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'grain_assessment_id' => ['nullable', 'exists:grain_assessments,id'],
            'batch_number'        => ['required', 'string', 'max:100', 'unique:milling_records,batch_number'],
            'milling_date'        => ['required', 'date'],
            'rice_input_kg'       => ['required', 'numeric', 'min:0.001'],
            'milled_output_kg'    => ['required', 'numeric', 'min:0'],
            'rice_variety'        => ['nullable', 'string', 'max:255'],
            'notes'               => ['nullable', 'string'],
            'status'              => ['nullable', 'in:Pending,Completed,Cancelled'],
        ];
    }
}
