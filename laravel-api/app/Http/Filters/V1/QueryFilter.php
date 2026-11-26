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
}
