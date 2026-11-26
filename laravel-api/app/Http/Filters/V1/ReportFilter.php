<?php

namespace App\Http\Filters\V1;

use Illuminate\Validation\ValidationException;

class ReportFilter extends QueryFilter
{
    protected array $sortable = [
        'reportType' => 'report_type',
        'startDate' => 'start_date',
        'endDate' => 'end_date',
        'generatedAt' => 'generated_at',
        'createdAt' => 'created_at',
        'updatedAt' => 'updated_at',
    ];

    public function reportType($value): void
    {
        $types = array_map('trim', explode(',', $value));
        $allowed = [
            'grain_quality',
            'ai_analysis',
            'milling_performance',
            'production_analytics',
            'full_summary',
        ];

        if (array_diff($types, $allowed) !== []) {
            throw ValidationException::withMessages([
                'reportType' => ['Allowed values are grain_quality, ai_analysis, milling_performance, production_analytics, and full_summary.'],
            ]);
        }

        $this->builder->whereIn('report_type', $types);
    }

    public function startDate($value): void
    {
        $this->applyDateRange('startDate', 'start_date', $value);
    }

    public function endDate($value): void
    {
        $this->applyDateRange('endDate', 'end_date', $value);
    }

    public function generatedAt($value): void
    {
        $this->applyDateRange('generatedAt', 'generated_at', $value);
    }

    public function createdAt($value): void
    {
        $this->applyDateRange('createdAt', 'created_at', $value);
    }

    public function include($value): void
    {
        $requested = array_filter(array_map('trim', explode(',', $value)));
        $map = [
            'author' => 'author',
            'generatedBy' => 'author',
            'generatedby' => 'author',
        ];

        $relations = [];
        foreach ($requested as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are author and generatedBy.'],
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
