<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MillingRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isList = $request->routeIs([
            'v1.milling-records.index',
            'v1.milling-records.low-recovery',
            'v1.users.milling-records.index',
        ]);

        $includes = [];
        if ($this->relationLoaded('author')) {
            $includes['author'] = new UserResource($this->author);
        } elseif ($this->relationLoaded('user')) {
            $includes['author'] = new UserResource($this->user);
        }
        if ($this->relationLoaded('grainAssessment') && $this->grainAssessment !== null) {
            $includes['grainAssessment'] = new GrainAssessmentResource($this->grainAssessment);
        }
        if ($this->relationLoaded('productionRecord') && $this->productionRecord !== null) {
            $includes['productionRecord'] = new ProductionRecordResource($this->productionRecord);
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

        if ($this->grain_assessment_id !== null) {
            $relationships['grainAssessment'] = [
                'data' => [
                    'type' => 'grain-assessment',
                    'id' => $this->grain_assessment_id,
                ],
                'links' => [
                    'self' => route('v1.grain-assessments.show', ['grain_assessment' => $this->grain_assessment_id]),
                ],
            ];
        }

        return [
            'type' => 'milling-record',
            'id' => $this->id,
            'attributes' => [
                'batchNumber' => $this->batch_number,
                'millingDate' => $this->milling_date?->toDateString(),
                'riceInputKg' => $this->rice_input_kg,
                'milledOutputKg' => $this->milled_output_kg,
                'millingRecoveryRate' => $this->milling_recovery_rate,
                'riceVariety' => $this->rice_variety,
                'status' => $this->status,
                'notes' => $this->when(! $isList, $this->notes),
                'createdAt' => $this->created_at,
                'updatedAt' => $this->updated_at,
            ],
            'relationships' => $relationships,
            'includes' => $this->when($includes !== [], $includes),
            'links' => [
                'self' => route('v1.milling-records.show', ['milling_record' => $this->id]),
            ],
        ];
    }
}
