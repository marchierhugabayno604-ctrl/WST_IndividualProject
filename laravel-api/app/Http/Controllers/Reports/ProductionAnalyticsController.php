<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\ReportAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductionAnalyticsController extends Controller
{
    public function __construct(private ReportAnalyticsService $service) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
            'group_by'   => ['nullable', 'in:daily,weekly,monthly,yearly'],
        ]);

        $data = $this->service->getProductionAnalytics(
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('group_by', 'daily')
        );

        return response()->json(['data' => $data]);
    }
}
