<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isList = $request->routeIs([
            'v1.production-records.index',
            'v1.users.production-records.index',
        ]);

        $includes = [];
        if ($this->relationLoaded('author')) {
            $includes['author'] = new UserResource($this->author);
        } elseif ($this->relationLoaded('user')) {
            $includes['author'] = new UserResource($this->user);
        }
        if ($this->relationLoaded('millingRecord') && $this->millingRecord !== null) {
            $includes['millingRecord'] = new MillingRecordResource($this->millingRecord);
        }

        $relationships = [
            'author' => [
                'data' => [
                    'type' => 'user',
                    'id' => $this->user_id,
                ],
                'links' => [
                    'self' => route('authors.show', ['author' => $this->user_id]),
                ],
            ],
        ];

        if ($this->milling_record_id !== null) {
            $relationships['millingRecord'] = [
                'data' => [
                    'type' => 'milling-record',
                    'id' => $this->milling_record_id,
                ],
                'links' => [
                    'self' => route('v1.milling-records.show', ['milling_record' => $this->milling_record_id]),
                ],
            ];
        }

        return [
            'type' => 'production-record',
            'id' => $this->id,
            'attributes' => [
                'productionDate' => $this->production_date?->toDateString(),
                'totalOutputKg' => $this->total_output_kg,
                'riceVariety' => $this->rice_variety,
                'notes' => $this->when(! $isList, $this->notes),
                'createdAt' => $this->created_at,
                'updatedAt' => $this->updated_at,
            ],
            'relationships' => $relationships,
            'includes' => $this->when($includes !== [], $includes),
            'links' => [
                'self' => route('v1.production-records.show', ['production_record' => $this->id]),
            ],
        ];
    }
}
