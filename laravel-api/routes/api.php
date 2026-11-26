<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GrainAssessmentController;
use App\Http\Controllers\AiAnalysisController;
use App\Http\Controllers\MillingRecordController;
use App\Http\Controllers\ProductionRecordController;
use App\Http\Controllers\Reports\ReportsDashboardController;
use App\Http\Controllers\Reports\GrainQualityReportController;
use App\Http\Controllers\Reports\AiAnalysisReportController;
use App\Http\Controllers\Reports\MillingPerformanceReportController;
use App\Http\Controllers\Reports\ProductionAnalyticsController;
use App\Http\Controllers\Reports\ReportExportController;
use App\Models\Product;
use Illuminate\Http\Request;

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
| Core Data Modules — CRUD
| All authenticated users (admin, mill_manager, operator)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Grain Assessments  — /api/grain-assessments
    Route::apiResource('grain-assessments', GrainAssessmentController::class);

    // AI Analyses        — /api/ai-analyses
    Route::apiResource('ai-analyses', AiAnalysisController::class);

    // Low recovery batches
    Route::get('milling-records/low-recovery', [MillingRecordController::class, 'lowRecovery']);

    // Milling Records    — /api/milling-records
    Route::apiResource('milling-records', MillingRecordController::class);

    // Production Records — /api/production-records
    Route::apiResource('production-records', ProductionRecordController::class);
});

/*
|--------------------------------------------------------------------------
| Reports Analytics Module
| Restricted to admin and mill_manager roles only
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin,mill_manager'])
    ->prefix('reports')
    ->group(function () {

        Route::get('/dashboard',           [ReportsDashboardController::class,        'index']);
        Route::get('/grain-quality',       [GrainQualityReportController::class,      'index']);
        Route::get('/ai-analysis',         [AiAnalysisReportController::class,        'index']);
        Route::get('/milling-performance', [MillingPerformanceReportController::class, 'index']);
        Route::get('/production',          [ProductionAnalyticsController::class,     'index']);

        // Saved report history
        Route::get('/',                         [ReportExportController::class, 'index']);
        Route::post('/',                        [ReportExportController::class, 'store']);
        Route::get('/{report}',                 [ReportExportController::class, 'show']);
        Route::get('/{report}/export/{format}', [ReportExportController::class, 'export']);
    });

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// TEMPORARY: delete in Step 7. Returns every product so we can see the seeded data.
Route::get('/products', function () {
    return Product::all();
});
