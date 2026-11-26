<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiAnalysisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isList = $request->routeIs('v1.ai-analyses.index');

        return [
            'type' => 'ai-analysis',
            'id' => $this->id,
            'attributes' => [
                'aiQualityGrade' => $this->ai_quality_grade,
                'confidenceScore' => $this->confidence_score,
                'millingRecommendation' => $this->milling_recommendation,
                'expectedMillingRecoveryPercentage' => $this->expected_milling_recovery_percentage,
                $this->mergeWhen(! $isList, [
                    'detectedDefects' => $this->detected_defects,
                    'gradeDistribution' => $this->grade_distribution,
                    'aiNotes' => $this->ai_notes,
                ]),
                'createdAt' => $this->created_at,
                'updatedAt' => $this->updated_at,
            ],
            'relationships' => [
                'grainAssessment' => [
                    'data' => [
                        'type' => 'grain-assessment',
                        'id' => $this->grain_assessment_id,
                    ],
                    'links' => [
                        'self' => route('v1.grain-assessments.show', ['grain_assessment' => $this->grain_assessment_id]),
                    ],
                ],
            ],
            'includes' => new GrainAssessmentResource($this->whenLoaded('grainAssessment')),
            'links' => [
                'self' => route('v1.ai-analyses.show', ['ai_analysis' => $this->id]),
            ],
        ];
    }
}
