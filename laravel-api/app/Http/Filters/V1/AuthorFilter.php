<?php

namespace App\Http\Filters\V1;

/**
 * The filters and sort columns allowed on the authors and users endpoints.
 */
class AuthorFilter extends QueryFilter
{
    // The columns clients may sort users by.
    protected array $sortable = [
        'name',
        'email',
        'role',
        'createdAt' => 'created_at',
        'updatedAt' => 'updated_at',
    ];

    // ?id=1,2,3 (one or several ids)
    public function id($value): void
    {
        $this->builder->whereIn('id', explode(',', $value));
    }

    // ?role=admin,mill_manager
    public function role($value): void
    {
        $this->builder->whereIn('role', array_map('trim', explode(',', $value)));
    }

    // ?name=*john* (wildcard search)
    public function name($value): void
    {
        $likeString = str_replace('*', '%', $value);
        $this->builder->where('name', 'like', $likeString);
    }

    // ?email=*@example.com (wildcard search)
    public function email($value): void
    {
        $likeString = str_replace('*', '%', $value);
        $this->builder->where('email', 'like', $likeString);
    }

    // ?createdAt=2026-08-19 or ?createdAt=from,to
    public function createdAt($value): void
    {
        $dates = explode(',', $value);
        if (count($dates) > 1) {
            $this->builder->whereBetween('created_at', $dates);

            return;
        }
        $this->builder->whereDate('created_at', $value);
    }

    // ?updatedAt=2026-08-19 or ?updatedAt=from,to
    public function updatedAt($value): void
    {
        $dates = explode(',', $value);
        if (count($dates) > 1) {
            $this->builder->whereBetween('updated_at', $dates);

            return;
        }
        $this->builder->whereDate('updated_at', $value);
    }

    // ?include=products,grainAssessments,millingRecords,productionRecords,reports
    public function include($value): void
    {
        $map = [
            'products' => 'products',
            'grainAssessments' => 'grainAssessments',
            'grainassessments' => 'grainAssessments',
            'millingRecords' => 'millingRecords',
            'millingrecords' => 'millingRecords',
            'productionRecords' => 'productionRecords',
            'productionrecords' => 'productionRecords',
            'reports' => 'reports',
        ];

        $relations = [];
        foreach (explode(',', $value) as $item) {
            $item = trim($item);
            if (isset($map[$item])) {
                $relations[] = $map[$item];
            }
        }

        if ($relations !== []) {
            $this->builder->with(array_unique($relations));
        }
    }
}
