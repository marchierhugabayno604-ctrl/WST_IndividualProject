<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\MillingRecordFilter;
use App\Http\Requests\Api\V1\ReplaceMillingRecordRequest;
use App\Http\Requests\Api\V1\StoreMillingRecordRequest;
use App\Http\Requests\Api\V1\UpdateMillingRecordRequest;
use App\Http\Resources\V1\MillingRecordResource;
use App\Models\MillingRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MillingRecordController extends APIController
{
    public function index(MillingRecordFilter $filters): JsonResponse
    {
        if (! $this->isAble('viewAny', MillingRecord::class)) {
            return $this->notAuthorized('You are not authorized to view milling records.');
        }

        $records = MillingRecord::filter($filters)
            ->paginate(15)
            ->withQueryString();

        return MillingRecordResource::collection($records)->response();
    }

    public function lowRecovery(Request $request, MillingRecordFilter $filters): JsonResponse
    {
        if (! $this->isAble('viewAny', MillingRecord::class)) {
            return $this->notAuthorized('You are not authorized to view milling records.');
        }

        $validated = $request->validate([
            'threshold' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
        ]);

        $threshold = (float) ($validated['threshold'] ?? 60);

        $query = MillingRecord::filter($filters)
            ->whereNotNull('milling_recovery_rate')
            ->where('milling_recovery_rate', '<', $threshold)
            ->orderBy('milling_recovery_rate')
            ->orderByDesc('milling_date');

        if (isset($validated['start_date'])) {
            $query->whereDate('milling_date', '>=', $validated['start_date']);
        }
        if (isset($validated['end_date'])) {
            $query->whereDate('milling_date', '<=', $validated['end_date']);
        }

        $alertCount = (clone $query)->count();
        $records = $query->paginate(15)->withQueryString();

        return $this->ok('Low milling recovery batches retrieved successfully.', [
            'threshold' => $threshold,
            'alertCount' => $alertCount,
            'records' => MillingRecordResource::collection($records)->response()->getData(true),
        ]);
    }

    public function store(StoreMillingRecordRequest $request): JsonResponse
    {
        if (! $this->isAble('create', MillingRecord::class)) {
            return $this->notAuthorized('You are not authorized to create milling records.');
        }

        $record = MillingRecord::create($request->mappedAttributes());

        return (new MillingRecordResource($record->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, MillingRecord $millingRecord): JsonResponse
    {
        if (! $this->isAble('view', $millingRecord)) {
            return $this->notAuthorized('You are not authorized to view this milling record.');
        }

        $this->loadRequestedIncludes($millingRecord, $request);

        return (new MillingRecordResource($millingRecord))->response();
    }

    public function replace(ReplaceMillingRecordRequest $request, MillingRecord $millingRecord): JsonResponse
    {
        if (! $this->isAble('replace', $millingRecord)) {
            return $this->notAuthorized('You are not authorized to replace this milling record.');
        }

        $millingRecord->update($request->mappedAttributes());

        return (new MillingRecordResource($millingRecord->refresh()))->response();
    }

    public function update(UpdateMillingRecordRequest $request, MillingRecord $millingRecord): JsonResponse
    {
        if (! $this->isAble('update', $millingRecord)) {
            return $this->notAuthorized('You are not authorized to update this milling record.');
        }

        $millingRecord->update($request->mappedAttributes());

        return (new MillingRecordResource($millingRecord->refresh()))->response();
    }

    public function destroy(MillingRecord $millingRecord): JsonResponse
    {
        if (! $this->isAble('delete', $millingRecord)) {
            return $this->notAuthorized('You are not authorized to delete this milling record.');
        }

        $millingRecord->delete();

        return $this->ok('Milling record successfully deleted');
    }

    private function loadRequestedIncludes(MillingRecord $millingRecord, Request $request): void
    {
        $param = (string) $request->query('include', '');
        if ($param === '') {
            return;
        }

        $map = [
            'author' => 'author',
            'user' => 'author',
            'grainAssessment' => 'grainAssessment',
            'grainassessment' => 'grainAssessment',
            'productionRecord' => 'productionRecord',
            'productionrecord' => 'productionRecord',
        ];

        $relations = [];
        foreach (array_filter(array_map('trim', explode(',', $param))) as $item) {
            if (! isset($map[$item])) {
                throw ValidationException::withMessages([
                    'include' => ['Allowed values are author, user, grainAssessment, and productionRecord.'],
                ]);
            }
            $relations[] = $map[$item];
        }

        if ($relations !== []) {
            $millingRecord->load(array_unique($relations));
        }
    }
}
