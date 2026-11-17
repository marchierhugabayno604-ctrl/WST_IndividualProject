<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGrainAssessmentRequest;
use App\Models\GrainAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GrainAssessmentController extends Controller
{
    // GET /api/grain-assessments
    public function index(Request $request): JsonResponse
    {
        $query = GrainAssessment::with('user:id,name', 'aiAnalysis')
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('quality_grade')) {
            $query->where('quality_grade', $request->quality_grade);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        return response()->json(['data' => $query->paginate(15)]);
    }

    // POST /api/grain-assessments
    public function store(StoreGrainAssessmentRequest $request): JsonResponse
    {
        $assessment = GrainAssessment::create(
            array_merge($request->validated(), ['user_id' => $request->user()->id])
        );

        return response()->json([
            'message' => 'Grain assessment created successfully.',
            'data'    => $assessment,
        ], 201);
    }

    // GET /api/grain-assessments/{id}
    public function show(GrainAssessment $grainAssessment): JsonResponse
    {
        return response()->json([
            'data' => $grainAssessment->load('user:id,name', 'aiAnalysis', 'millingRecord'),
        ]);
    }

    // PUT /api/grain-assessments/{id}
    public function update(StoreGrainAssessmentRequest $request, GrainAssessment $grainAssessment): JsonResponse
    {
        $grainAssessment->update($request->validated());

        return response()->json([
            'message' => 'Grain assessment updated successfully.',
            'data'    => $grainAssessment->fresh(),
        ]);
    }

    // DELETE /api/grain-assessments/{id}
    public function destroy(GrainAssessment $grainAssessment): JsonResponse
    {
        $grainAssessment->delete();

        return response()->json(['message' => 'Grain assessment deleted successfully.']);
    }
}
