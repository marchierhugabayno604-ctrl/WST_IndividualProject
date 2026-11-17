<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\ReportAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;

class ReportExportController extends Controller
{
    public function __construct(private ReportAnalyticsService $service) {}

    /**
     * Save a generated report snapshot to the reports table.
     * Returns the saved Report record.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'report_type' => ['required', 'in:grain_quality,ai_analysis,milling_performance,production_analytics,full_summary'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['required', 'date', 'after_or_equal:start_date'],
            'group_by'    => ['nullable', 'in:daily,weekly,monthly,yearly'],
        ]);

        $start    = $validated['start_date'];
        $end      = $validated['end_date'];
        $groupBy  = $request->input('group_by', 'daily');
        $type     = $validated['report_type'];

        $data = match ($type) {
            'grain_quality'         => $this->service->getGrainQualityReport($start, $end),
            'ai_analysis'           => $this->service->getAiAnalysisReport($start, $end),
            'milling_performance'   => $this->service->getMillingPerformanceReport($start, $end),
            'production_analytics'  => $this->service->getProductionAnalytics($start, $end, $groupBy),
            'full_summary'          => [
                'dashboard'          => $this->service->getDashboardSummary($start, $end),
                'grain_quality'      => $this->service->getGrainQualityReport($start, $end),
                'ai_analysis'        => $this->service->getAiAnalysisReport($start, $end),
                'milling_performance'=> $this->service->getMillingPerformanceReport($start, $end),
                'production'         => $this->service->getProductionAnalytics($start, $end, $groupBy),
            ],
        };

        $report = Report::create([
            'generated_by' => $request->user()->id,
            'report_type'  => $type,
            'start_date'   => $start,
            'end_date'     => $end,
            'report_data'  => $data,
            'generated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Report saved successfully.',
            'data'    => $report,
        ], 201);
    }

    /**
     * List saved reports for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $reports = Report::where('generated_by', $request->user()->id)
            ->orderByDesc('generated_at')
            ->paginate(15);

        return response()->json(['data' => $reports]);
    }

    /**
     * Show a single saved report.
     */
    public function show(Report $report): JsonResponse
    {
        return response()->json(['data' => $report->load('generatedBy:id,name')]);
    }

    /**
     * Export a saved report as JSON (frontend handles PDF/Excel rendering).
     * Returns the report_data payload so the frontend (React/Vue/etc.)
     * can pass it to a PDF or Excel library such as jsPDF or SheetJS.
     */
    public function export(Report $report, string $format): JsonResponse
    {
        $allowed = ['pdf', 'excel', 'print'];

        if (! in_array($format, $allowed)) {
            return response()->json(['message' => "Format '{$format}' is not supported. Use: pdf, excel, print."], 422);
        }

        return response()->json([
            'format'      => $format,
            'report_type' => $report->report_type,
            'start_date'  => $report->start_date,
            'end_date'    => $report->end_date,
            'generated_at'=> $report->generated_at,
            'generated_by'=> $report->generatedBy?->name,
            'data'        => $report->report_data,
        ]);
    }
}
