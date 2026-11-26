<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\MillingRecordFilter;
use App\Http\Requests\Api\V1\ReplaceMillingRecordRequest;
use App\Http\Requests\Api\V1\StoreMillingRecordRequest;
use App\Http\Requests\Api\V1\UpdateMillingRecordRequest;
use App\Http\Resources\V1\MillingRecordResource;
use App\Models\MillingRecord;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserMillingRecordsController extends APIController
{
    public function index(Request $request, User $user, MillingRecordFilter $filters): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->tokenCan(Abilities::ReadMillingRecord)
            || (! $actor->tokenCan(Abilities::ReadUser) && $actor->getKey() !== $user->getKey())) {
            return $this->notAuthorized('You are not authorized to view these milling records.');
        }

        $records = MillingRecord::where('user_id', $user->id)
            ->filter($filters)
            ->paginate(15)
            ->withQueryString();

        return MillingRecordResource::collection($records)->response();
    }

    public function store(StoreMillingRecordRequest $request, User $user): JsonResponse
    {
        if (! $this->isAble('createFor', [MillingRecord::class, $user])) {
            return $this->notAuthorized('You are not authorized to create milling records for this user.');
        }

        $record = $user->millingRecords()->create($request->mappedAttributes());

        return (new MillingRecordResource($record->refresh()))->response()->setStatusCode(201);
    }

    public function replace(ReplaceMillingRecordRequest $request, User $user, MillingRecord $millingRecord): JsonResponse
    {
        if (! $this->isAble('replace', $millingRecord)) {
            return $this->notAuthorized('You are not authorized to replace this milling record.');
        }

        $millingRecord->update($request->mappedAttributes());

        return (new MillingRecordResource($millingRecord->refresh()))->response();
    }

    public function update(UpdateMillingRecordRequest $request, User $user, MillingRecord $millingRecord): JsonResponse
    {
        if (! $this->isAble('update', $millingRecord)) {
            return $this->notAuthorized('You are not authorized to update this milling record.');
        }

        $millingRecord->update($request->mappedAttributes());

        return (new MillingRecordResource($millingRecord->refresh()))->response();
    }

    public function destroy(User $user, MillingRecord $millingRecord): JsonResponse
    {
        if (! $this->isAble('delete', $millingRecord)) {
            return $this->notAuthorized('You are not authorized to delete this milling record.');
        }

        $millingRecord->delete();

        return $this->ok('Milling record successfully deleted');
    }
}
