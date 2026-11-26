<?php

namespace App\Http\Filters\V1;

use Illuminate\Validation\ValidationException;

class ProductionRecordFilter extends QueryFilter
{
    protected array $sortable = [
        'productionDate' => 'production_date',
        'totalOutputKg' => 'total_output_kg',
        'riceVariety' => 'rice_variety',
        'createdAt' => 'created_at',
        'updatedAt' => 'updated_at',
    ];

    public function riceVariety($value): void
    {
        $this->builder->where('rice_variety', 'like', str_replace('*', '%', $value));
    }

    public function millingRecordId($value): void
    {
        $this->builder->whereIn('milling_record_id', explode(',', $value));
    }

    public function productionDate($value): void
    {
        $this->applyDateRange('productionDate', 'production_date', $value);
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
            'millingRecord' => 'millingRecord',
            'millingrecord' => 'millingRecord',
        ];

        $relations = [];
        foreach ($requested as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are author, user, and millingRecord.'],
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
