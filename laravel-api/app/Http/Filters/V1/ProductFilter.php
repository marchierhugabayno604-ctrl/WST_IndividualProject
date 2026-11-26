<?php

namespace App\Http\Filters\V1;

use Illuminate\Validation\ValidationException;

/**
 * The filters allowed on the products endpoints.
 */
class ProductFilter extends QueryFilter
{
    // The columns clients may sort products by.
    protected array $sortable = [
        'product' => 'name',
        'status',
        'price',
        'createdAt' => 'created_at',
        'updatedAt' => 'updated_at',
    ];

    /**
     * ?createdAt=2026-08-19 (one day) or a comma-separated date range.
     */
    public function createdAt($value): void
    {
        $this->validateDateRange('createdAt', $value);
        $dates = explode(',', $value);

        if (count($dates) > 1) {
            $this->builder->whereBetween('created_at', $dates);

            return;
        }

        $this->builder->whereDate('created_at', $value);
    }

    /**
     * ?updatedAt=... works exactly like createdAt, on updated_at.
     */
    public function updatedAt($value): void
    {
        $this->validateDateRange('updatedAt', $value);
        $dates = explode(',', $value);

        if (count($dates) > 1) {
            $this->builder->whereBetween('updated_at', $dates);

            return;
        }

        $this->builder->whereDate('updated_at', $value);
    }

    /**
     * ?include=author loads the author. Only relationship names on the allowed list are accepted.
     */
    public function include($value): void
    {
        $includes = array_filter(explode(',', $value));
        $unknown = array_diff($includes, ['author', 'user', 'details']);

        if ($unknown !== []) {
            throw ValidationException::withMessages(['include' => ['Allowed values are author, user, and details.']]);
        }

        $allowed = array_intersect($includes, ['author', 'user']);

        if ($allowed !== []) {
            $this->builder->with('author');
        }
    }

    /**
     * ?status=A or ?status=A,H (one or several statuses).
     */
    public function status($value): void
    {
        $statuses = explode(',', $value);
        $unknown = array_diff($statuses, ['active', 'inactive', 'A', 'C', 'H', 'X']);

        if ($unknown !== []) {
            throw ValidationException::withMessages(['status' => ['Use one or more supported status values.']]);
        }

        $this->builder->whereIn('status', $statuses);
    }

    /**
     * ?product=*phone* (the * wildcard becomes SQL '%' in a LIKE search).
     */
    public function product($value): void
    {
        $likeString = str_replace('*', '%', $value);

        // The existing products table names this column "name"; Product exposes it as "product".
        $this->builder->where('name', 'like', $likeString);
    }

    private function validateDateRange(string $field, string $value): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}(,\d{4}-\d{2}-\d{2})?$/', $value)) {
            throw ValidationException::withMessages([$field => ['Use YYYY-MM-DD or YYYY-MM-DD,YYYY-MM-DD.']]);
        }
    }
}
