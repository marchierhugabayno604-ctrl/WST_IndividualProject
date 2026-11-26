<?php

namespace App\Http\Filters\V1;

use Illuminate\Validation\ValidationException;

class GrainAssessmentFilter extends QueryFilter
{
    protected array $sortable = [
        'riceVariety' => 'rice_variety',
        'sampleWeightKg' => 'sample_weight_kg',
        'harvestDate' => 'harvest_date',
        'originLocation' => 'origin_location',
        'qualityGrade' => 'quality_grade',
        'status',
        'createdAt' => 'created_at',
        'updatedAt' => 'updated_at',
    ];

    public function status($value): void
    {
        $statuses = array_map('trim', explode(',', $value));
        $unknown = array_diff($statuses, ['Pending', 'Assessed', 'Approved', 'Rejected']);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'status' => ['Allowed values are Pending, Assessed, Approved, and Rejected.'],
            ]);
        }

        $this->builder->whereIn('status', $statuses);
    }

    public function qualityGrade($value): void
    {
        $grades = array_map('trim', explode(',', $value));
        $unknown = array_diff($grades, ['Grade A', 'Grade B', 'Grade C', 'Substandard', 'Rejected']);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'qualityGrade' => ['Allowed values are Grade A, Grade B, Grade C, Substandard, and Rejected.'],
            ]);
        }

        $this->builder->whereIn('quality_grade', $grades);
    }

    public function riceVariety($value): void
    {
        $this->builder->where('rice_variety', 'like', str_replace('*', '%', $value));
    }

    public function originLocation($value): void
    {
        $this->builder->where('origin_location', 'like', str_replace('*', '%', $value));
    }

    public function harvestDate($value): void
    {
        $this->applyDateRange('harvestDate', 'harvest_date', $value);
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
            'author' => 'author',
            'user' => 'author',
            'aiAnalysis' => 'aiAnalysis',
            'aianalysis' => 'aiAnalysis',
            'millingRecord' => 'millingRecord',
            'millingrecord' => 'millingRecord',
        ];

        $relations = [];
        foreach ($requested as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are author, user, aiAnalysis, and millingRecord.'],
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
