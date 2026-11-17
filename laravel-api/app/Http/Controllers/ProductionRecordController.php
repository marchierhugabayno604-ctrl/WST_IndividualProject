<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductionRecordRequest;
use App\Models\ProductionRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductionRecordController extends Controller
{
    // GET /api/production-records
    public function index(Request $request): JsonResponse
    {
        $query = ProductionRecord::with('user:id,name', 'millingRecord:id,batch_number,milling_recovery_rate')
            ->orderByDesc('production_date');

        if ($request->filled('start_date')) {
            $query->whereDate('production_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('production_date', '<=', $request->end_date);
        }
        if ($request->filled('rice_variety')) {
            $query->where('rice_variety', 'like', '%' . $request->rice_variety . '%');
        }

        return response()->json(['data' => $query->paginate(15)]);
    }

    // POST /api/production-records
    public function store(StoreProductionRecordRequest $request): JsonResponse
    {
        $record = ProductionRecord::create(
            array_merge($request->validated(), ['user_id' => $request->user()->id])
        );

        return response()->json([
            'message' => 'Production record created successfully.',
            'data'    => $record,
        ], 201);
    }

    // GET /api/production-records/{id}
    public function show(ProductionRecord $productionRecord): JsonResponse
    {
        return response()->json([
            'data' => $productionRecord->load('user:id,name', 'millingRecord'),
        ]);
    }

    // PUT /api/production-records/{id}
    public function update(StoreProductionRecordRequest $request, ProductionRecord $productionRecord): JsonResponse
    {
        $productionRecord->update($request->validated());

        return response()->json([
            'message' => 'Production record updated successfully.',
            'data'    => $productionRecord->fresh(),
        ]);
    }

    // DELETE /api/production-records/{id}
    public function destroy(ProductionRecord $productionRecord): JsonResponse
    {
        $productionRecord->delete();

        return response()->json(['message' => 'Production record deleted successfully.']);
    }
}
