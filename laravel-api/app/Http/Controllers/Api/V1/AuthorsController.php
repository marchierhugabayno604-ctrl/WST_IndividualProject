<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\AuthorFilter;
use App\Http\Resources\V1\UserResource;
use App\Models\User;

/**
 * Read-only view of users who have authored records across the API.
 */
class AuthorsController extends APIController
{
    /**
     * GET /api/v1/authors
     * Lists users who own at least one product or milling/grain/production/report record.
     */
    public function index(AuthorFilter $filters)
    {
        $authors = User::query()
            ->where(function ($query): void {
                $query->whereHas('products')
                    ->orWhereHas('grainAssessments')
                    ->orWhereHas('millingRecords')
                    ->orWhereHas('productionRecords')
                    ->orWhereHas('reports');
            })
            ->filter($filters)
            ->paginate()
            ->withQueryString();

        return UserResource::collection($authors);
    }

    /**
     * GET /api/v1/authors/{author}
     * Returns one author (route model binding loads the User).
     */
    public function show(User $author)
    {
        $relations = [];
        foreach (['products', 'grainAssessments', 'millingRecords', 'productionRecords', 'reports'] as $relation) {
            if ($this->include($relation)) {
                $relations[] = $relation;
            }
        }

        if ($relations !== []) {
            $author->load($relations);
        }

        return new UserResource($author);
    }
}
