<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\GrainAssessmentFilter;
use App\Http\Requests\Api\V1\ReplaceGrainAssessmentRequest;
use App\Http\Requests\Api\V1\StoreGrainAssessmentRequest;
use App\Http\Requests\Api\V1\UpdateGrainAssessmentRequest;
use App\Http\Resources\V1\GrainAssessmentResource;
use App\Models\GrainAssessment;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserGrainAssessmentsController extends APIController
{
    public function index(Request $request, User $user, GrainAssessmentFilter $filters): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->tokenCan(Abilities::ReadGrainAssessment)
            || (! $actor->tokenCan(Abilities::ReadUser) && $actor->getKey() !== $user->getKey())) {
            return $this->notAuthorized('You are not authorized to view these grain assessments.');
        }

        $assessments = GrainAssessment::where('user_id', $user->id)
            ->filter($filters)
            ->paginate(15)
            ->withQueryString();

        return GrainAssessmentResource::collection($assessments)->response();
    }

    public function store(StoreGrainAssessmentRequest $request, User $user): JsonResponse
    {
        if (! $this->isAble('createFor', [GrainAssessment::class, $user])) {
            return $this->notAuthorized('You are not authorized to create grain assessments for this user.');
        }

        $assessment = $user->grainAssessments()->create($request->mappedAttributes());

        return (new GrainAssessmentResource($assessment->refresh()))->response()->setStatusCode(201);
    }

    public function replace(ReplaceGrainAssessmentRequest $request, User $user, GrainAssessment $grainAssessment): JsonResponse
    {
        if (! $this->isAble('replace', $grainAssessment)) {
            return $this->notAuthorized('You are not authorized to replace this grain assessment.');
        }

        $grainAssessment->update($request->mappedAttributes());

        return (new GrainAssessmentResource($grainAssessment->refresh()))->response();
    }

    public function update(UpdateGrainAssessmentRequest $request, User $user, GrainAssessment $grainAssessment): JsonResponse
    {
        if (! $this->isAble('update', $grainAssessment)) {
            return $this->notAuthorized('You are not authorized to update this grain assessment.');
        }

        $grainAssessment->update($request->mappedAttributes());

        return (new GrainAssessmentResource($grainAssessment->refresh()))->response();
    }

    public function destroy(User $user, GrainAssessment $grainAssessment): JsonResponse
    {
        if (! $this->isAble('delete', $grainAssessment)) {
            return $this->notAuthorized('You are not authorized to delete this grain assessment.');
        }

        $grainAssessment->delete();

        return $this->ok('Grain assessment successfully deleted');
    }
}
