<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ProductQuery
{
    public static function filtered(Builder $query, Request $request): Builder
    {
        $validated = Validator::make($request->query(), [
            'status' => ['sometimes', 'string', 'in:active,inactive,A,C,H,X'],
            'product' => ['sometimes', 'string', 'max:255'],
            'createdAt' => ['sometimes', 'string', 'max:45'],
            'sort' => ['sometimes', 'string', 'max:100'],
            'include' => ['sometimes', 'string', 'max:100'],
        ])->validate();

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (isset($validated['product'])) {
            $query->where('name', 'like', str_replace('*', '%', $validated['product']));
        }

        if (isset($validated['createdAt'])) {
            $dates = explode(',', $validated['createdAt']);
            if (count($dates) > 2 || ! preg_match('/^\d{4}-\d{2}-\d{2}(,\d{4}-\d{2}-\d{2})?$/', $validated['createdAt'])) {
                throw ValidationException::withMessages(['createdAt' => ['Use YYYY-MM-DD or YYYY-MM-DD,YYYY-MM-DD.']]);
            }
            $query->whereDate('created_at', '>=', $dates[0]);
            if (isset($dates[1])) {
                $query->whereDate('created_at', '<=', $dates[1]);
            }
        }

        if (isset($validated['include'])) {
            $includes = array_filter(explode(',', $validated['include']));
            $unknown = array_diff($includes, ['author', 'user', 'details']);
            if ($unknown !== []) {
                throw ValidationException::withMessages(['include' => ['Allowed values are author, user, and details.']]);
            }
        }

        $sortable = ['name' => 'name', 'status' => 'status', 'price' => 'price', 'createdAt' => 'created_at'];
        if (isset($validated['sort'])) {
            foreach (explode(',', $validated['sort']) as $sort) {
                $descending = str_starts_with($sort, '-');
                $key = ltrim($sort, '-');
                if (! isset($sortable[$key])) {
                    throw ValidationException::withMessages(['sort' => ['Allowed columns: name, status, price, createdAt.']]);
                }
                $query->orderBy($sortable[$key], $descending ? 'desc' : 'asc');
            }
        } else {
            $query->latest('created_at');
        }

        return $query;
    }

    /**
     * Preserve the product API's existing safe sort allowlist and default order.
     */
    public static function sorted(Builder $query, Request $request): Builder
    {
        $validated = Validator::make($request->query(), [
            'sort' => ['sometimes', 'string', 'max:100'],
        ])->validate();

        $sortable = ['name' => 'name', 'status' => 'status', 'price' => 'price', 'createdAt' => 'created_at'];
        if (isset($validated['sort'])) {
            foreach (explode(',', $validated['sort']) as $sort) {
                $descending = str_starts_with($sort, '-');
                $key = ltrim($sort, '-');
                if (! isset($sortable[$key])) {
                    throw ValidationException::withMessages(['sort' => ['Allowed columns: name, status, price, createdAt.']]);
                }
                $query->orderBy($sortable[$key], $descending ? 'desc' : 'asc');
            }
        } else {
            $query->latest('created_at');
        }

        return $query;
    }

    public static function loadRequestedRelationships(Product $product, Request $request): Product
    {
        $includes = array_filter(explode(',', (string) $request->query('include', '')));
        $unknown = array_diff($includes, ['author', 'user', 'details']);
        if ($unknown !== []) {
            throw ValidationException::withMessages(['include' => ['Allowed values are author, user, and details.']]);
        }
        return $product;
    }
}
