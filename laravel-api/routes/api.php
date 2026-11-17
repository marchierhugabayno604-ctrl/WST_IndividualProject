<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Reports\ReportsDashboardController;
use App\Http\Controllers\Reports\GrainQualityReportController;
use App\Http\Controllers\Reports\AiAnalysisReportController;
use App\Http\Controllers\Reports\MillingPerformanceReportController;
use App\Http\Controllers\Reports\ProductionAnalyticsController;
use App\Http\Controllers\Reports\ReportExportController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Reports Analytics Module
|--------------------------------------------------------------------------
| All routes require authentication via Laravel Sanctum.
| Role-based access (Admin / Mill Manager) should be enforced here
| once the roles system is implemented.
*/
Route::middleware('auth:sanctum')->prefix('reports')->group(function () {

    // Dashboard summary
    Route::get('/dashboard', [ReportsDashboardController::class, 'index']);

    // Grain quality report
    Route::get('/grain-quality', [GrainQualityReportController::class, 'index']);

    // AI analysis report
    Route::get('/ai-analysis', [AiAnalysisReportController::class, 'index']);

    // Milling performance report
    Route::get('/milling-performance', [MillingPerformanceReportController::class, 'index']);

    // Production analytics (supports ?group_by=daily|weekly|monthly|yearly)
    Route::get('/production', [ProductionAnalyticsController::class, 'index']);

    // Saved reports (store, list, view, export)
    Route::get('/',                        [ReportExportController::class, 'index']);
    Route::post('/',                       [ReportExportController::class, 'store']);
    Route::get('/{report}',                [ReportExportController::class, 'show']);
    Route::get('/{report}/export/{format}',[ReportExportController::class, 'export']);
});
