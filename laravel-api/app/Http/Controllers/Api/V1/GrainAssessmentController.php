<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\GrainAssessmentFilter;
use App\Http\Requests\Api\V1\ReplaceGrainAssessmentRequest;
use App\Http\Requests\Api\V1\StoreGrainAssessmentRequest;
use App\Http\Requests\Api\V1\UpdateGrainAssessmentRequest;
use App\Http\Resources\V1\GrainAssessmentResource;
use App\Models\GrainAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GrainAssessmentController extends APIController
{
    public function index(GrainAssessmentFilter $filters): JsonResponse
    {
        if (! $this->isAble('viewAny', GrainAssessment::class)) {
            return $this->notAuthorized('You are not authorized to view grain assessments.');
        }

        $assessments = GrainAssessment::filter($filters)
            ->paginate(15)
            ->withQueryString();

        return GrainAssessmentResource::collection($assessments)->response();
    }

    public function store(StoreGrainAssessmentRequest $request): JsonResponse
    {
        if (! $this->isAble('create', GrainAssessment::class)) {
            return $this->notAuthorized('You are not authorized to create grain assessments.');
        }

        $assessment = GrainAssessment::create($request->mappedAttributes());

        return (new GrainAssessmentResource($assessment->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, GrainAssessment $grainAssessment): JsonResponse
    {
        if (! $this->isAble('view', $grainAssessment)) {
            return $this->notAuthorized('You are not authorized to view this grain assessment.');
        }

        $this->loadRequestedIncludes($grainAssessment, $request);

        return (new GrainAssessmentResource($grainAssessment))->response();
    }

    public function replace(ReplaceGrainAssessmentRequest $request, GrainAssessment $grainAssessment): JsonResponse
    {
        if (! $this->isAble('replace', $grainAssessment)) {
            return $this->notAuthorized('You are not authorized to replace this grain assessment.');
        }

        $grainAssessment->update($request->mappedAttributes());

        return (new GrainAssessmentResource($grainAssessment->refresh()))->response();
    }

    public function update(UpdateGrainAssessmentRequest $request, GrainAssessment $grainAssessment): JsonResponse
    {
        if (! $this->isAble('update', $grainAssessment)) {
            return $this->notAuthorized('You are not authorized to update this grain assessment.');
        }

        $grainAssessment->update($request->mappedAttributes());

        return (new GrainAssessmentResource($grainAssessment->refresh()))->response();
    }

    public function destroy(GrainAssessment $grainAssessment): JsonResponse
    {
        if (! $this->isAble('delete', $grainAssessment)) {
            return $this->notAuthorized('You are not authorized to delete this grain assessment.');
        }

        $grainAssessment->delete();

        return $this->ok('Grain assessment successfully deleted');
    }

    private function loadRequestedIncludes(GrainAssessment $grainAssessment, Request $request): void
    {
        $param = (string) $request->query('include', '');
        if ($param === '') {
            return;
        }

        $map = [
            'author' => 'author',
            'user' => 'author',
            'aiAnalysis' => 'aiAnalysis',
            'aianalysis' => 'aiAnalysis',
            'millingRecord' => 'millingRecord',
            'millingrecord' => 'millingRecord',
        ];

        $relations = [];
        foreach (array_filter(array_map('trim', explode(',', $param))) as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are author, user, aiAnalysis, and millingRecord.'],
                ]);
            }
            $relations[] = $map[$item];
        }

        if ($relations !== []) {
            $grainAssessment->load(array_unique($relations));
        }
    }
}
