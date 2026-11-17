<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAiAnalysisRequest;
use App\Models\AiAnalysis;
use App\Models\GrainAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAnalysisController extends Controller
{
    // GET /api/ai-analyses
    public function index(Request $request): JsonResponse
    {
        $query = AiAnalysis::with('grainAssessment:id,rice_variety,sample_weight_kg,quality_grade')
            ->orderByDesc('created_at');

        if ($request->filled('ai_quality_grade')) {
            $query->where('ai_quality_grade', $request->ai_quality_grade);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        return response()->json(['data' => $query->paginate(15)]);
    }

    // POST /api/ai-analyses
    public function store(StoreAiAnalysisRequest $request): JsonResponse
    {
        // Prevent duplicate AI analysis for the same grain assessment
        $exists = AiAnalysis::where('grain_assessment_id', $request->grain_assessment_id)->exists();
        if ($exists) {
            return response()->json([
                'message' => 'An AI analysis already exists for this grain assessment. Use PUT to update it.',
            ], 422);
        }

        $analysis = AiAnalysis::create($request->validated());

        // Auto-update the grain assessment quality grade to match AI result
        GrainAssessment::where('id', $request->grain_assessment_id)->update([
            'quality_grade' => $request->ai_quality_grade,
            'status'        => 'Assessed',
        ]);

        return response()->json([
            'message' => 'AI analysis recorded successfully.',
            'data'    => $analysis->load('grainAssessment'),
        ], 201);
    }

    // GET /api/ai-analyses/{id}
    public function show(AiAnalysis $aiAnalysis): JsonResponse
    {
        return response()->json([
            'data' => $aiAnalysis->load('grainAssessment.user:id,name'),
        ]);
    }

    // PUT /api/ai-analyses/{id}
    public function update(StoreAiAnalysisRequest $request, AiAnalysis $aiAnalysis): JsonResponse
    {
        $aiAnalysis->update($request->validated());

        return response()->json([
            'message' => 'AI analysis updated successfully.',
            'data'    => $aiAnalysis->fresh(),
        ]);
    }

    // DELETE /api/ai-analyses/{id}
    public function destroy(AiAnalysis $aiAnalysis): JsonResponse
    {
        $aiAnalysis->delete();

        return response()->json(['message' => 'AI analysis deleted successfully.']);
    }
}
