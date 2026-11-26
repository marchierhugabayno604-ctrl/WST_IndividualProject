<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GrainAssessmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isList = $request->routeIs(['v1.grain-assessments.index', 'v1.users.grain-assessments.index']);

        $includes = [];
        if ($this->relationLoaded('author')) {
            $includes['author'] = new UserResource($this->author);
        } elseif ($this->relationLoaded('user')) {
            $includes['author'] = new UserResource($this->user);
        }
        if ($this->relationLoaded('aiAnalysis') && $this->aiAnalysis !== null) {
            $includes['aiAnalysis'] = new AiAnalysisResource($this->aiAnalysis);
        }
        if ($this->relationLoaded('millingRecord') && $this->millingRecord !== null) {
            $includes['millingRecord'] = new MillingRecordResource($this->millingRecord);
        }

        return [
            'type' => 'grain-assessment',
            'id' => $this->id,
            'attributes' => [
                'riceVariety' => $this->rice_variety,
                'sampleWeightKg' => $this->sample_weight_kg,
                'harvestDate' => $this->harvest_date?->toDateString(),
                'originLocation' => $this->origin_location,
                'qualityGrade' => $this->quality_grade,
                'status' => $this->status,
                $this->mergeWhen(! $isList, [
                    'imagePath' => $this->image_path,
                    'wholeGrainPercentage' => $this->whole_grain_percentage,
                    'brokenGrainPercentage' => $this->broken_grain_percentage,
                    'chalkyGrainPercentage' => $this->chalky_grain_percentage,
                    'discoloredGrainPercentage' => $this->discolored_grain_percentage,
                    'moistureContentPercentage' => $this->moisture_content_percentage,
                    'impurityPercentage' => $this->impurity_percentage,
                    'defectiveGrainPercentage' => $this->defective_grain_percentage,
                ]),
                'createdAt' => $this->created_at,
                'updatedAt' => $this->updated_at,
            ],
            'relationships' => [
                'author' => [
                    'data' => [
                        'type' => 'user',
                        'id' => $this->user_id,
                    ],
                    'links' => [
                        'self' => route('authors.show', ['author' => $this->user_id]),
                    ],
                ],
            ],
            'includes' => $this->when($includes !== [], $includes),
            'links' => [
                'self' => route('v1.grain-assessments.show', ['grain_assessment' => $this->id]),
            ],
        ];
    }
}
