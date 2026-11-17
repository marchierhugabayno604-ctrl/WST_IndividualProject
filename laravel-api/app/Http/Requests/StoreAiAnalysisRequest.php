<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAiAnalysisRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'grain_assessment_id'                  => ['required', 'exists:grain_assessments,id'],
            'ai_quality_grade'                     => ['required', 'in:Grade A,Grade B,Grade C,Substandard,Rejected'],
            'confidence_score'                     => ['required', 'numeric', 'min:0', 'max:100'],
            'detected_defects'                     => ['nullable', 'array'],
            'detected_defects.*'                   => ['string', 'max:100'],
            'grade_distribution'                   => ['nullable', 'array'],
            'milling_recommendation'               => ['nullable', 'in:Full Milling,Partial Milling,Whitening Only,Reject - Not Suitable for Milling'],
            'expected_milling_recovery_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ai_notes'                             => ['nullable', 'string'],
        ];
    }
}
