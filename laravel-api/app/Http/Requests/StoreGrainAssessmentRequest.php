<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGrainAssessmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'rice_variety'                => ['nullable', 'string', 'max:255'],
            'sample_weight_kg'            => ['required', 'numeric', 'min:0.001'],
            'harvest_date'                => ['nullable', 'date'],
            'origin_location'             => ['nullable', 'string', 'max:255'],
            'image_path'                  => ['nullable', 'string', 'max:500'],
            'whole_grain_percentage'      => ['nullable', 'numeric', 'min:0', 'max:100'],
            'broken_grain_percentage'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'chalky_grain_percentage'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discolored_grain_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'moisture_content_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'impurity_percentage'         => ['nullable', 'numeric', 'min:0', 'max:100'],
            'defective_grain_percentage'  => ['nullable', 'numeric', 'min:0', 'max:100'],
            'quality_grade'               => ['nullable', 'in:Grade A,Grade B,Grade C,Substandard,Rejected'],
            'status'                      => ['nullable', 'in:Pending,Assessed,Approved,Rejected'],
        ];
    }
}
