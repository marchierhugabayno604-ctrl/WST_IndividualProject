<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.reportType' => [
                'required',
                'in:grain_quality,ai_analysis,milling_performance,production_analytics,full_summary',
            ],
            'data.attributes.startDate' => ['required', 'date'],
            'data.attributes.endDate' => ['required', 'date', 'after_or_equal:data.attributes.startDate'],
            'data.attributes.groupBy' => ['sometimes', 'nullable', 'in:daily,weekly,monthly,yearly'],
        ];
    }
}
