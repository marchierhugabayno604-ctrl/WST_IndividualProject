<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\ReportFilter;
use App\Http\Requests\Api\V1\StoreReportRequest;
use App\Http\Resources\V1\ReportResource;
use App\Models\Report;
use App\Services\ReportAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends APIController
{
    public function __construct(private ReportAnalyticsService $service) {}

    public function index(ReportFilter $filters): JsonResponse
    {
        if (! $this->isAble('viewAny', Report::class)) {
            return $this->notAuthorized('You are not authorized to view reports.');
        }

        $reports = Report::filter($filters)
            ->paginate(15)
            ->withQueryString();

        return ReportResource::collection($reports)->response();
    }

    public function store(StoreReportRequest $request): JsonResponse
    {
        if (! $this->isAble('create', Report::class)) {
            return $this->notAuthorized('You are not authorized to generate reports.');
        }

        $type = $request->input('data.attributes.reportType');
        $start = $request->input('data.attributes.startDate');
        $end = $request->input('data.attributes.endDate');
        $groupBy = $request->input('data.attributes.groupBy', 'daily');

        $report = Report::create([
            'generated_by' => $request->user()->id,
            'report_type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'report_data' => $this->buildReportSnapshot($type, $start, $end, $groupBy),
            'generated_at' => now(),
        ]);

        return (new ReportResource($report->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, Report $report): JsonResponse
    {
        if (! $this->isAble('view', $report)) {
            return $this->notAuthorized('You are not authorized to view this report.');
        }

        $param = (string) $request->query('include', '');
        if ($param !== '') {
            $requested = array_filter(array_map('trim', explode(',', $param)));
            foreach ($requested as $item) {
                if (! in_array($item, ['author', 'generatedBy', 'generatedby'], true)) {
                    throw ValidationException::withMessages([
                        'include' => ['Allowed values are author and generatedBy.'],
                    ]);
                }
            }
            $report->load('author');
        }

        return (new ReportResource($report))->response();
    }

    public function destroy(Report $report): JsonResponse
    {
        if (! $this->isAble('delete', $report)) {
            return $this->notAuthorized('You are not authorized to delete this report.');
        }

        $report->delete();

        return $this->ok('Report successfully deleted');
    }

    public function export(Report $report, string $format): JsonResponse
    {
        if (! $this->isAble('view', $report)) {
            return $this->notAuthorized('You are not authorized to export this report.');
        }

        if (! in_array($format, ['pdf', 'excel', 'print'], true)) {
            return $this->error("Format '{$format}' is not supported. Use: pdf, excel, print.", 422);
        }

        $report->load('generatedBy');

        return $this->ok('Report export generated successfully.', [
            'format' => $format,
            'reportType' => $report->report_type,
            'startDate' => $report->start_date?->toDateString(),
            'endDate' => $report->end_date?->toDateString(),
            'generatedAt' => $report->generated_at,
            'generatedBy' => $report->generatedBy?->name,
            'reportData' => $report->report_data,
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (! $this->isAble('viewAny', Report::class)) {
            return $this->notAuthorized('You are not authorized to view analytics reports.');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        return $this->ok(
            'Dashboard summary retrieved.',
            $this->service->getDashboardSummary($validated['start_date'] ?? null, $validated['end_date'] ?? null),
        );
    }

    public function grainQuality(Request $request): JsonResponse
    {
        if (! $this->isAble('viewAny', Report::class)) {
            return $this->notAuthorized('You are not authorized to view analytics reports.');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        return $this->ok(
            'Grain quality report retrieved.',
            $this->service->getGrainQualityReport($validated['start_date'] ?? null, $validated['end_date'] ?? null),
        );
    }

    public function aiAnalysis(Request $request): JsonResponse
    {
        if (! $this->isAble('viewAny', Report::class)) {
            return $this->notAuthorized('You are not authorized to view analytics reports.');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        return $this->ok(
            'AI analysis report retrieved.',
            $this->service->getAiAnalysisReport($validated['start_date'] ?? null, $validated['end_date'] ?? null),
        );
    }

    public function millingPerformance(Request $request): JsonResponse
    {
        if (! $this->isAble('viewAny', Report::class)) {
            return $this->notAuthorized('You are not authorized to view analytics reports.');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        return $this->ok(
            'Milling performance report retrieved.',
            $this->service->getMillingPerformanceReport($validated['start_date'] ?? null, $validated['end_date'] ?? null),
        );
    }

    public function production(Request $request): JsonResponse
    {
        if (! $this->isAble('viewAny', Report::class)) {
            return $this->notAuthorized('You are not authorized to view analytics reports.');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'group_by' => ['nullable', 'in:daily,weekly,monthly,yearly'],
        ]);

        return $this->ok(
            'Production analytics retrieved.',
            $this->service->getProductionAnalytics(
                $validated['start_date'] ?? null,
                $validated['end_date'] ?? null,
                $validated['group_by'] ?? 'daily',
            ),
        );
    }

    private function buildReportSnapshot(string $type, string $start, string $end, string $groupBy): array
    {
        return match ($type) {
            'grain_quality' => $this->service->getGrainQualityReport($start, $end),
            'ai_analysis' => $this->service->getAiAnalysisReport($start, $end),
            'milling_performance' => $this->service->getMillingPerformanceReport($start, $end),
            'production_analytics' => $this->service->getProductionAnalytics($start, $end, $groupBy),
            'full_summary' => [
                'dashboard' => $this->service->getDashboardSummary($start, $end),
                'grain_quality' => $this->service->getGrainQualityReport($start, $end),
                'ai_analysis' => $this->service->getAiAnalysisReport($start, $end),
                'milling_performance' => $this->service->getMillingPerformanceReport($start, $end),
                'production' => $this->service->getProductionAnalytics($start, $end, $groupBy),
            ],
        };
    }
}
