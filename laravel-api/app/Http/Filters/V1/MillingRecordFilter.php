<?php

namespace App\Http\Filters\V1;

use Illuminate\Validation\ValidationException;

class MillingRecordFilter extends QueryFilter
{
    protected array $sortable = [
        'batchNumber' => 'batch_number',
        'millingDate' => 'milling_date',
        'riceInputKg' => 'rice_input_kg',
        'milledOutputKg' => 'milled_output_kg',
        'millingRecoveryRate' => 'milling_recovery_rate',
        'riceVariety' => 'rice_variety',
        'status',
        'createdAt' => 'created_at',
        'updatedAt' => 'updated_at',
    ];

    public function status($value): void
    {
        $statuses = array_map('trim', explode(',', $value));
        $unknown = array_diff($statuses, ['Pending', 'Completed', 'Cancelled']);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'status' => ['Allowed values are Pending, Completed, and Cancelled.'],
            ]);
        }

        $this->builder->whereIn('status', $statuses);
    }

    public function batchNumber($value): void
    {
        $this->builder->where('batch_number', 'like', str_replace('*', '%', $value));
    }

    public function riceVariety($value): void
    {
        $this->builder->where('rice_variety', 'like', str_replace('*', '%', $value));
    }

    public function minRecovery($value): void
    {
        if (! is_numeric($value) || $value < 0 || $value > 100) {
            throw ValidationException::withMessages(['minRecovery' => ['minRecovery must be between 0 and 100.']]);
        }

        $this->builder->where('milling_recovery_rate', '>=', (float) $value);
    }

    public function maxRecovery($value): void
    {
        if (! is_numeric($value) || $value < 0 || $value > 100) {
            throw ValidationException::withMessages(['maxRecovery' => ['maxRecovery must be between 0 and 100.']]);
        }

        $this->builder->where('milling_recovery_rate', '<=', (float) $value);
    }

    public function millingDate($value): void
    {
        $this->applyDateRange('millingDate', 'milling_date', $value);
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
            'grainAssessment' => 'grainAssessment',
            'grainassessment' => 'grainAssessment',
            'productionRecord' => 'productionRecord',
            'productionrecord' => 'productionRecord',
        ];

        $relations = [];
        foreach ($requested as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are author, user, grainAssessment, and productionRecord.'],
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
