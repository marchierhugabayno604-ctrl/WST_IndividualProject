<?php

namespace App\Http\Filters\V1;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Base class for every filter. It turns query-string parameters into query conditions.
 */
abstract class QueryFilter
{
    protected Builder $builder;

    protected Request $request;

    // Child classes whitelist public sort names and map them to real database columns.
    protected array $sortable = [];

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Loop over the query parameters and call a matching filter method if it exists.
     * Parameters without a method are ignored.
     */
    public function apply(Builder $builder): Builder
    {
        $this->builder = $builder;

        foreach ($this->request->query() as $key => $value) {
            // Skip apply and names starting with _ so clients cannot call internal methods.
            if ($key !== 'apply' && ! str_starts_with($key, '_') && method_exists($this, $key)) {
                $this->$key($value);
            }
        }

        return $builder;
    }

    /**
     * ?sort=name sorts ascending; ?sort=-createdAt sorts descending.
     * Unknown columns are ignored rather than passed to the database.
     */
    protected function sort($value): void
    {
        foreach (explode(',', $value) as $sortAttribute) {
            $direction = 'asc';

            if (str_starts_with($sortAttribute, '-')) {
                $direction = 'desc';
                $sortAttribute = substr($sortAttribute, 1);
            }

            if (! in_array($sortAttribute, $this->sortable, true)
                && ! array_key_exists($sortAttribute, $this->sortable)) {
                continue;
            }

            $columnName = $this->sortable[$sortAttribute] ?? $sortAttribute;
            $this->builder->orderBy($columnName, $direction);
        }
    }
}
