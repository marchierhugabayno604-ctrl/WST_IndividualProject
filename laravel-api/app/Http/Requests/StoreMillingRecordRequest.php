<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMillingRecordRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $millingRecord = $this->route('milling_record');

        return [
            'grain_assessment_id' => ['nullable', 'exists:grain_assessments,id'],
            'batch_number'        => ['required', 'string', 'max:100', Rule::unique('milling_records', 'batch_number')->ignore($millingRecord)],
            'milling_date'        => ['required', 'date'],
            'rice_input_kg'       => ['required', 'numeric', 'min:0.001'],
            'milled_output_kg'    => ['required', 'numeric', 'min:0'],
            'rice_variety'        => ['nullable', 'string', 'max:255'],
            'notes'               => ['nullable', 'string'],
            'status'              => ['nullable', 'in:Pending,Completed,Cancelled'],
        ];
    }
}
