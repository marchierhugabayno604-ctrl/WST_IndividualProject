<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMillingRecordRequest;
use App\Models\MillingRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MillingRecordController extends Controller
{
    // GET /api/milling-records
    public function index(Request $request): JsonResponse
    {
        $query = MillingRecord::with('user:id,name', 'grainAssessment:id,rice_variety,quality_grade')
            ->orderByDesc('milling_date');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('milling_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('milling_date', '<=', $request->end_date);
        }

        return response()->json(['data' => $query->paginate(15)]);
    }

    // POST /api/milling-records
    public function store(StoreMillingRecordRequest $request): JsonResponse
    {
        $record = MillingRecord::create(
            array_merge($request->validated(), ['user_id' => $request->user()->id])
        );

        return response()->json([
            'message' => 'Milling record created successfully.',
            'data'    => $record,
        ], 201);
    }

    // GET /api/milling-records/{id}
    public function show(MillingRecord $millingRecord): JsonResponse
    {
        return response()->json([
            'data' => $millingRecord->load('user:id,name', 'grainAssessment', 'productionRecord'),
        ]);
    }

    // PUT /api/milling-records/{id}
    public function update(StoreMillingRecordRequest $request, MillingRecord $millingRecord): JsonResponse
    {
        // Allow updating batch_number only if it's the same record
        if ($request->batch_number !== $millingRecord->batch_number) {
            $request->validate([
                'batch_number' => 'unique:milling_records,batch_number',
            ]);
        }

        $millingRecord->update($request->validated());

        return response()->json([
            'message' => 'Milling record updated successfully.',
            'data'    => $millingRecord->fresh(),
        ]);
    }

    // DELETE /api/milling-records/{id}
    public function destroy(MillingRecord $millingRecord): JsonResponse
    {
        $millingRecord->delete();

        return response()->json(['message' => 'Milling record deleted successfully.']);
    }
}
