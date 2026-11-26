<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\ProductionRecordFilter;
use App\Http\Requests\Api\V1\ReplaceProductionRecordRequest;
use App\Http\Requests\Api\V1\StoreProductionRecordRequest;
use App\Http\Requests\Api\V1\UpdateProductionRecordRequest;
use App\Http\Resources\V1\ProductionRecordResource;
use App\Models\ProductionRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductionRecordController extends APIController
{
    public function index(ProductionRecordFilter $filters): JsonResponse
    {
        if (! $this->isAble('viewAny', ProductionRecord::class)) {
            return $this->notAuthorized('You are not authorized to view production records.');
        }

        $records = ProductionRecord::filter($filters)
            ->paginate(15)
            ->withQueryString();

        return ProductionRecordResource::collection($records)->response();
    }

    public function store(StoreProductionRecordRequest $request): JsonResponse
    {
        if (! $this->isAble('create', ProductionRecord::class)) {
            return $this->notAuthorized('You are not authorized to create production records.');
        }

        $record = ProductionRecord::create($request->mappedAttributes());

        return (new ProductionRecordResource($record->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, ProductionRecord $productionRecord): JsonResponse
    {
        if (! $this->isAble('view', $productionRecord)) {
            return $this->notAuthorized('You are not authorized to view this production record.');
        }

        $this->loadRequestedIncludes($productionRecord, $request);

        return (new ProductionRecordResource($productionRecord))->response();
    }

    public function replace(ReplaceProductionRecordRequest $request, ProductionRecord $productionRecord): JsonResponse
    {
        if (! $this->isAble('replace', $productionRecord)) {
            return $this->notAuthorized('You are not authorized to replace this production record.');
        }

        $productionRecord->update($request->mappedAttributes());

        return (new ProductionRecordResource($productionRecord->refresh()))->response();
    }

    public function update(UpdateProductionRecordRequest $request, ProductionRecord $productionRecord): JsonResponse
    {
        if (! $this->isAble('update', $productionRecord)) {
            return $this->notAuthorized('You are not authorized to update this production record.');
        }

        $productionRecord->update($request->mappedAttributes());

        return (new ProductionRecordResource($productionRecord->refresh()))->response();
    }

    public function destroy(ProductionRecord $productionRecord): JsonResponse
    {
        if (! $this->isAble('delete', $productionRecord)) {
            return $this->notAuthorized('You are not authorized to delete this production record.');
        }

        $productionRecord->delete();

        return $this->ok('Production record successfully deleted');
    }

    private function loadRequestedIncludes(ProductionRecord $productionRecord, Request $request): void
    {
        $param = (string) $request->query('include', '');
        if ($param === '') {
            return;
        }

        $map = [
            'author' => 'author',
            'user' => 'author',
            'millingRecord' => 'millingRecord',
            'millingrecord' => 'millingRecord',
        ];

        $relations = [];
        foreach (array_filter(array_map('trim', explode(',', $param))) as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are author, user, and millingRecord.'],
                ]);
            }
            $relations[] = $map[$item];
        }

        if ($relations !== []) {
            $productionRecord->load(array_unique($relations));
        }
    }
}
