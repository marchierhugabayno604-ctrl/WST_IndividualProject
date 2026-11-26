<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Transforms a User model into the JSON structure our API returns.
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $loadedRelations = [];
        if ($this->relationLoaded('products')) {
            $loadedRelations['products'] = ProductResource::collection($this->products);
        }
        if ($this->relationLoaded('grainAssessments')) {
            $loadedRelations['grainAssessments'] = GrainAssessmentResource::collection($this->grainAssessments);
        }
        if ($this->relationLoaded('millingRecords')) {
            $loadedRelations['millingRecords'] = MillingRecordResource::collection($this->millingRecords);
        }
        if ($this->relationLoaded('productionRecords')) {
            $loadedRelations['productionRecords'] = ProductionRecordResource::collection($this->productionRecords);
        }
        if ($this->relationLoaded('reports')) {
            $loadedRelations['reports'] = ReportResource::collection($this->reports);
        }

        // Preserve Lesson 11 flat array shape when only products is included.
        $includes = count($loadedRelations) === 1 && isset($loadedRelations['products'])
            ? $loadedRelations['products']
            : $loadedRelations;

        return [
            'type' => 'user',
            'id' => $this->id,
            'attributes' => [
                'name' => $this->name,
                'email' => $this->email,
                'role' => $this->role,
                'isManager' => (bool) ($this->is_manager || $this->role === 'admin' || $this->role === 'mill_manager'),
                // These fields appear only on the authors and users endpoints
                $this->mergeWhen($request->routeIs(['authors.*', 'users.*']), [
                    'emailVerifiedAt' => $this->email_verified_at,
                    'createdAt' => $this->created_at,
                    'updatedAt' => $this->updated_at,
                ]),
            ],
            'includes' => $this->when($loadedRelations !== [], $includes),
            'links' => [
                'self' => $request->routeIs('users.*')
                    ? route('users.show', ['user' => $this->id])
                    : route('authors.show', ['author' => $this->id]),
            ],
        ];
    }
}
