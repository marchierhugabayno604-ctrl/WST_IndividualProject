<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Reports\ReportsDashboardController;
use App\Http\Controllers\Reports\GrainQualityReportController;
use App\Http\Controllers\Reports\AiAnalysisReportController;
use App\Http\Controllers\Reports\MillingPerformanceReportController;
use App\Http\Controllers\Reports\ProductionAnalyticsController;
use App\Http\Controllers\Reports\ReportExportController;

/*
|--------------------------------------------------------------------------
| Authentication Routes (public)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me',      [AuthController::class, 'me']);
    });
});

/*
|--------------------------------------------------------------------------
| Reports Analytics Module
| Protected: must be logged in (Sanctum) + must be admin or mill_manager
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin,mill_manager'])
    ->prefix('reports')
    ->group(function () {

        // Dashboard summary
        Route::get('/dashboard',          [ReportsDashboardController::class,       'index']);

        // Grain quality report
        Route::get('/grain-quality',      [GrainQualityReportController::class,     'index']);

        // AI analysis report
        Route::get('/ai-analysis',        [AiAnalysisReportController::class,       'index']);

        // Milling performance report
        Route::get('/milling-performance',[MillingPerformanceReportController::class,'index']);

        // Production analytics  (?group_by=daily|weekly|monthly|yearly)
        Route::get('/production',         [ProductionAnalyticsController::class,    'index']);

        // Saved report history
        Route::get('/',                         [ReportExportController::class, 'index']);
        Route::post('/',                        [ReportExportController::class, 'store']);
        Route::get('/{report}',                 [ReportExportController::class, 'show']);
        Route::get('/{report}/export/{format}', [ReportExportController::class, 'export']);
    });
