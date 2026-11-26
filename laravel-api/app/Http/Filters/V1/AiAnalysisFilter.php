<?php

namespace App\Http\Filters\V1;

use Illuminate\Validation\ValidationException;

class AiAnalysisFilter extends QueryFilter
{
    protected array $sortable = [
        'aiQualityGrade' => 'ai_quality_grade',
        'confidenceScore' => 'confidence_score',
        'expectedMillingRecoveryPercentage' => 'expected_milling_recovery_percentage',
        'createdAt' => 'created_at',
        'updatedAt' => 'updated_at',
    ];

    public function aiQualityGrade($value): void
    {
        $grades = array_map('trim', explode(',', $value));
        $unknown = array_diff($grades, ['Grade A', 'Grade B', 'Grade C', 'Substandard', 'Rejected']);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'aiQualityGrade' => ['Allowed values are Grade A, Grade B, Grade C, Substandard, and Rejected.'],
            ]);
        }

        $this->builder->whereIn('ai_quality_grade', $grades);
    }

    public function millingRecommendation($value): void
    {
        $recommendations = array_map('trim', explode(',', $value));
        $allowed = [
            'Full Milling',
            'Partial Milling',
            'Whitening Only',
            'Reject - Not Suitable for Milling',
        ];
        if (array_diff($recommendations, $allowed) !== []) {
            throw ValidationException::withMessages([
                'millingRecommendation' => ['Use one or more supported milling recommendation values.'],
            ]);
        }

        $this->builder->whereIn('milling_recommendation', $recommendations);
    }

    public function minConfidence($value): void
    {
        if (! is_numeric($value) || $value < 0 || $value > 100) {
            throw ValidationException::withMessages([
                'minConfidence' => ['minConfidence must be a number between 0 and 100.'],
            ]);
        }

        $this->builder->where('confidence_score', '>=', (float) $value);
    }

    public function grainAssessmentId($value): void
    {
        $this->builder->whereIn('grain_assessment_id', explode(',', $value));
    }

    public function createdAt($value): void
    {
        $this->applyDateRange('createdAt', 'created_at', $value);
    }

    public function updatedAt($value): void
    {
        $this->applyDateRange('updatedAt', 'updated_at', $value);
    }

    public function include($value): void
    {
        $requested = array_filter(array_map('trim', explode(',', $value)));
        $map = [
            'grainAssessment' => 'grainAssessment',
            'grainassessment' => 'grainAssessment',
        ];

        $relations = [];
        foreach ($requested as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are grainAssessment.'],
                ]);
            }
            $relations[] = $map[$item];
        }

        if ($relations !== []) {
            $this->builder->with(array_unique($relations));
        }
    }

    private function applyDateRange(string $field, string $column, string $value): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}(,\d{4}-\d{2}-\d{2})?$/', $value)) {
            throw ValidationException::withMessages([$field => ['Use YYYY-MM-DD or YYYY-MM-DD,YYYY-MM-DD.']]);
        }

        $dates = explode(',', $value);
        if (count($dates) > 1) {
            $this->builder->whereDate($column, '>=', $dates[0])
                ->whereDate($column, '<=', $dates[1]);

            return;
        }

        $this->builder->whereDate($column, $dates[0]);
    }
}
