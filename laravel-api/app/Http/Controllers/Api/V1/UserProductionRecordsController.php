<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\ProductionRecordFilter;
use App\Http\Requests\Api\V1\ReplaceProductionRecordRequest;
use App\Http\Requests\Api\V1\StoreProductionRecordRequest;
use App\Http\Requests\Api\V1\UpdateProductionRecordRequest;
use App\Http\Resources\V1\ProductionRecordResource;
use App\Models\ProductionRecord;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserProductionRecordsController extends APIController
{
    public function index(Request $request, User $user, ProductionRecordFilter $filters): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->tokenCan(Abilities::ReadProductionRecord)
            || (! $actor->tokenCan(Abilities::ReadUser) && $actor->getKey() !== $user->getKey())) {
            return $this->notAuthorized('You are not authorized to view these production records.');
        }

        $records = ProductionRecord::where('user_id', $user->id)
            ->filter($filters)
            ->paginate(15)
            ->withQueryString();

        return ProductionRecordResource::collection($records)->response();
    }

    public function store(StoreProductionRecordRequest $request, User $user): JsonResponse
    {
        if (! $this->isAble('createFor', [ProductionRecord::class, $user])) {
            return $this->notAuthorized('You are not authorized to create production records for this user.');
        }

        $record = $user->productionRecords()->create($request->mappedAttributes());

        return (new ProductionRecordResource($record->refresh()))->response()->setStatusCode(201);
    }

    public function replace(ReplaceProductionRecordRequest $request, User $user, ProductionRecord $productionRecord): JsonResponse
    {
        if (! $this->isAble('replace', $productionRecord)) {
            return $this->notAuthorized('You are not authorized to replace this production record.');
        }

        $productionRecord->update($request->mappedAttributes());

        return (new ProductionRecordResource($productionRecord->refresh()))->response();
    }

    public function update(UpdateProductionRecordRequest $request, User $user, ProductionRecord $productionRecord): JsonResponse
    {
        if (! $this->isAble('update', $productionRecord)) {
            return $this->notAuthorized('You are not authorized to update this production record.');
        }

        $productionRecord->update($request->mappedAttributes());

        return (new ProductionRecordResource($productionRecord->refresh()))->response();
    }

    public function destroy(User $user, ProductionRecord $productionRecord): JsonResponse
    {
        if (! $this->isAble('delete', $productionRecord)) {
            return $this->notAuthorized('You are not authorized to delete this production record.');
        }

        $productionRecord->delete();

        return $this->ok('Production record successfully deleted');
    }
}
