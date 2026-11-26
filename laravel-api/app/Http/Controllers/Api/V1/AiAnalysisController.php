<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\AiAnalysisFilter;
use App\Http\Requests\Api\V1\ReplaceAiAnalysisRequest;
use App\Http\Requests\Api\V1\StoreAiAnalysisRequest;
use App\Http\Requests\Api\V1\UpdateAiAnalysisRequest;
use App\Http\Resources\V1\AiAnalysisResource;
use App\Models\AiAnalysis;
use App\Models\GrainAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AiAnalysisController extends APIController
{
    public function index(AiAnalysisFilter $filters): JsonResponse
    {
        if (! $this->isAble('viewAny', AiAnalysis::class)) {
            return $this->notAuthorized('You are not authorized to view AI analyses.');
        }

        $analyses = AiAnalysis::filter($filters)
            ->paginate(15)
            ->withQueryString();

        return AiAnalysisResource::collection($analyses)->response();
    }

    public function store(StoreAiAnalysisRequest $request): JsonResponse
    {
        if (! $this->isAble('create', AiAnalysis::class)) {
            return $this->notAuthorized('You are not authorized to create AI analyses.');
        }

        $attributes = $request->mappedAttributes();
        $analysis = AiAnalysis::create($attributes);

        // Preserve existing domain behavior: sync parent grain assessment grade and status.
        GrainAssessment::where('id', $analysis->grain_assessment_id)->update([
            'quality_grade' => $analysis->ai_quality_grade,
            'status' => 'Assessed',
        ]);

        return (new AiAnalysisResource($analysis->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, AiAnalysis $aiAnalysis): JsonResponse
    {
        if (! $this->isAble('view', $aiAnalysis)) {
            return $this->notAuthorized('You are not authorized to view this AI analysis.');
        }

        $param = (string) $request->query('include', '');
        if ($param !== '') {
            $requested = array_filter(array_map('trim', explode(',', $param)));
            foreach ($requested as $item) {
                if (! in_array($item, ['grainAssessment', 'grainassessment'], true)) {
                    throw ValidationException::withMessages([
                        'include' => ['Allowed values are grainAssessment.'],
                    ]);
                }
            }
            $aiAnalysis->load('grainAssessment');
        }

        return (new AiAnalysisResource($aiAnalysis))->response();
    }

    public function replace(ReplaceAiAnalysisRequest $request, AiAnalysis $aiAnalysis): JsonResponse
    {
        if (! $this->isAble('replace', $aiAnalysis)) {
            return $this->notAuthorized('You are not authorized to replace this AI analysis.');
        }

        $aiAnalysis->update($request->mappedAttributes());

        GrainAssessment::where('id', $aiAnalysis->grain_assessment_id)->update([
            'quality_grade' => $aiAnalysis->ai_quality_grade,
            'status' => 'Assessed',
        ]);

        return (new AiAnalysisResource($aiAnalysis->refresh()))->response();
    }

    public function update(UpdateAiAnalysisRequest $request, AiAnalysis $aiAnalysis): JsonResponse
    {
        if (! $this->isAble('update', $aiAnalysis)) {
            return $this->notAuthorized('You are not authorized to update this AI analysis.');
        }

        $attributes = $request->mappedAttributes();
        $aiAnalysis->update($attributes);

        if (array_key_exists('ai_quality_grade', $attributes)) {
            GrainAssessment::where('id', $aiAnalysis->grain_assessment_id)->update([
                'quality_grade' => $aiAnalysis->ai_quality_grade,
            ]);
        }

        return (new AiAnalysisResource($aiAnalysis->refresh()))->response();
    }

    public function destroy(AiAnalysis $aiAnalysis): JsonResponse
    {
        if (! $this->isAble('delete', $aiAnalysis)) {
            return $this->notAuthorized('You are not authorized to delete this AI analysis.');
        }

        $aiAnalysis->delete();

        return $this->ok('AI analysis successfully deleted');
    }
}
