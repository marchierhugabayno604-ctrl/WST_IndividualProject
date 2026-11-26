<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\ReportFilter;
use App\Http\Requests\Api\V1\StoreReportRequest;
use App\Http\Resources\V1\ReportResource;
use App\Models\Report;
use App\Models\User;
use App\Permissions\V1\Abilities;
use App\Services\ReportAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserReportsController extends APIController
{
    public function __construct(private ReportAnalyticsService $service) {}

    public function index(Request $request, User $user, ReportFilter $filters): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->tokenCan(Abilities::ReadReport)
            || (! $actor->tokenCan(Abilities::ReadUser) && $actor->getKey() !== $user->getKey())) {
            return $this->notAuthorized('You are not authorized to view these reports.');
        }

        $reports = Report::where('generated_by', $user->id)
            ->filter($filters)
            ->paginate(15)
            ->withQueryString();

        return ReportResource::collection($reports)->response();
    }

    public function store(StoreReportRequest $request, User $user): JsonResponse
    {
        if (! $this->isAble('createFor', [Report::class, $user])) {
            return $this->notAuthorized('You are not authorized to create reports for this user.');
        }

        $type = $request->input('data.attributes.reportType');
        $start = $request->input('data.attributes.startDate');
        $end = $request->input('data.attributes.endDate');
        $groupBy = $request->input('data.attributes.groupBy', 'daily');

        $data = match ($type) {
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

        $report = $user->reports()->create([
            'report_type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'report_data' => $data,
            'generated_at' => now(),
        ]);

        return (new ReportResource($report->refresh()))->response()->setStatusCode(201);
    }

    public function destroy(User $user, Report $report): JsonResponse
    {
        if (! $this->isAble('delete', $report)) {
            return $this->notAuthorized('You are not authorized to delete this report.');
        }

        $report->delete();

        return $this->ok('Report successfully deleted');
    }
}
