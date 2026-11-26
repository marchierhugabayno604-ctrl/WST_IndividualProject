<?php

use App\Http\Controllers\Api\V1\AiAnalysisController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorsController;
use App\Http\Controllers\Api\V1\GrainAssessmentController;
use App\Http\Controllers\Api\V1\MillingRecordController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProductionRecordController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserGrainAssessmentsController;
use App\Http\Controllers\Api\V1\UserMillingRecordsController;
use App\Http\Controllers\Api\V1\UserProductionRecordsController;
use App\Http\Controllers\Api\V1\UserProductsController;
use App\Http\Controllers\Api\V1\UserReportsController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware(['auth:api', 'jwt.version'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');
    });
});

Route::middleware(['auth:api', 'jwt.version'])->group(function () {
    // Products (tutorial resource preserved)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::put('/products/{product}', [ProductController::class, 'replace'])->name('products.replace');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    // Grain Assessments
    Route::get('/grain-assessments', [GrainAssessmentController::class, 'index'])->name('v1.grain-assessments.index');
    Route::post('/grain-assessments', [GrainAssessmentController::class, 'store'])->name('v1.grain-assessments.store');
    Route::get('/grain-assessments/{grain_assessment}', [GrainAssessmentController::class, 'show'])->name('v1.grain-assessments.show');
    Route::put('/grain-assessments/{grain_assessment}', [GrainAssessmentController::class, 'replace'])->name('v1.grain-assessments.replace');
    Route::patch('/grain-assessments/{grain_assessment}', [GrainAssessmentController::class, 'update'])->name('v1.grain-assessments.update');
    Route::delete('/grain-assessments/{grain_assessment}', [GrainAssessmentController::class, 'destroy'])->name('v1.grain-assessments.destroy');

    // AI Analyses
    Route::get('/ai-analyses', [AiAnalysisController::class, 'index'])->name('v1.ai-analyses.index');
    Route::post('/ai-analyses', [AiAnalysisController::class, 'store'])->name('v1.ai-analyses.store');
    Route::get('/ai-analyses/{ai_analysis}', [AiAnalysisController::class, 'show'])->name('v1.ai-analyses.show');
    Route::put('/ai-analyses/{ai_analysis}', [AiAnalysisController::class, 'replace'])->name('v1.ai-analyses.replace');
    Route::patch('/ai-analyses/{ai_analysis}', [AiAnalysisController::class, 'update'])->name('v1.ai-analyses.update');
    Route::delete('/ai-analyses/{ai_analysis}', [AiAnalysisController::class, 'destroy'])->name('v1.ai-analyses.destroy');

    // Milling Records (low-recovery before wildcard {milling_record})
    Route::get('/milling-records/low-recovery', [MillingRecordController::class, 'lowRecovery'])->name('v1.milling-records.low-recovery');
    Route::get('/milling-records', [MillingRecordController::class, 'index'])->name('v1.milling-records.index');
    Route::post('/milling-records', [MillingRecordController::class, 'store'])->name('v1.milling-records.store');
    Route::get('/milling-records/{milling_record}', [MillingRecordController::class, 'show'])->name('v1.milling-records.show');
    Route::put('/milling-records/{milling_record}', [MillingRecordController::class, 'replace'])->name('v1.milling-records.replace');
    Route::patch('/milling-records/{milling_record}', [MillingRecordController::class, 'update'])->name('v1.milling-records.update');
    Route::delete('/milling-records/{milling_record}', [MillingRecordController::class, 'destroy'])->name('v1.milling-records.destroy');

    // Production Records
    Route::get('/production-records', [ProductionRecordController::class, 'index'])->name('v1.production-records.index');
    Route::post('/production-records', [ProductionRecordController::class, 'store'])->name('v1.production-records.store');
    Route::get('/production-records/{production_record}', [ProductionRecordController::class, 'show'])->name('v1.production-records.show');
    Route::put('/production-records/{production_record}', [ProductionRecordController::class, 'replace'])->name('v1.production-records.replace');
    Route::patch('/production-records/{production_record}', [ProductionRecordController::class, 'update'])->name('v1.production-records.update');
    Route::delete('/production-records/{production_record}', [ProductionRecordController::class, 'destroy'])->name('v1.production-records.destroy');

    // Reports & Analytics (static analytics routes before {report})
    Route::prefix('reports')->name('v1.reports.')->group(function () {
        Route::get('/dashboard', [ReportController::class, 'dashboard'])->name('dashboard');
        Route::get('/grain-quality', [ReportController::class, 'grainQuality'])->name('grain-quality');
        Route::get('/ai-analysis', [ReportController::class, 'aiAnalysis'])->name('ai-analysis');
        Route::get('/milling-performance', [ReportController::class, 'millingPerformance'])->name('milling-performance');
        Route::get('/production', [ReportController::class, 'production'])->name('production');

        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::post('/', [ReportController::class, 'store'])->name('store');
        Route::get('/{report}', [ReportController::class, 'show'])->name('show');
        Route::delete('/{report}', [ReportController::class, 'destroy'])->name('destroy');
        Route::get('/{report}/export/{format}', [ReportController::class, 'export'])->name('export');
    });

    // Authors are read only: list and show
    Route::apiResource('authors', AuthorsController::class)->only(['index', 'show']);

    // Users CRUD
    Route::apiResource('users', UserController::class)->except(['update']);
    Route::put('/users/{user}', [UserController::class, 'replace'])->name('users.replace');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');

    // Nested user products
    Route::get('/users/{user}/products', [UserProductsController::class, 'index'])->name('users.products.index')->scopeBindings();
    Route::post('/users/{user}/products', [UserProductsController::class, 'store'])->name('users.products.store')->scopeBindings();
    Route::put('/users/{user}/products/{product}', [UserProductsController::class, 'replace'])->name('users.products.replace')->scopeBindings();
    Route::patch('/users/{user}/products/{product}', [UserProductsController::class, 'update'])->name('users.products.update')->scopeBindings();
    Route::delete('/users/{user}/products/{product}', [UserProductsController::class, 'destroy'])->name('users.products.destroy')->scopeBindings();

    // Nested user grain assessments
    Route::get('/users/{user}/grain-assessments', [UserGrainAssessmentsController::class, 'index'])->name('v1.users.grain-assessments.index')->scopeBindings();
    Route::post('/users/{user}/grain-assessments', [UserGrainAssessmentsController::class, 'store'])->name('v1.users.grain-assessments.store')->scopeBindings();
    Route::put('/users/{user}/grain-assessments/{grain_assessment}', [UserGrainAssessmentsController::class, 'replace'])->name('v1.users.grain-assessments.replace')->scopeBindings();
    Route::patch('/users/{user}/grain-assessments/{grain_assessment}', [UserGrainAssessmentsController::class, 'update'])->name('v1.users.grain-assessments.update')->scopeBindings();
    Route::delete('/users/{user}/grain-assessments/{grain_assessment}', [UserGrainAssessmentsController::class, 'destroy'])->name('v1.users.grain-assessments.destroy')->scopeBindings();

    // Nested user milling records
    Route::get('/users/{user}/milling-records', [UserMillingRecordsController::class, 'index'])->name('v1.users.milling-records.index')->scopeBindings();
    Route::post('/users/{user}/milling-records', [UserMillingRecordsController::class, 'store'])->name('v1.users.milling-records.store')->scopeBindings();
    Route::put('/users/{user}/milling-records/{milling_record}', [UserMillingRecordsController::class, 'replace'])->name('v1.users.milling-records.replace')->scopeBindings();
    Route::patch('/users/{user}/milling-records/{milling_record}', [UserMillingRecordsController::class, 'update'])->name('v1.users.milling-records.update')->scopeBindings();
    Route::delete('/users/{user}/milling-records/{milling_record}', [UserMillingRecordsController::class, 'destroy'])->name('v1.users.milling-records.destroy')->scopeBindings();

    // Nested user production records
    Route::get('/users/{user}/production-records', [UserProductionRecordsController::class, 'index'])->name('v1.users.production-records.index')->scopeBindings();
    Route::post('/users/{user}/production-records', [UserProductionRecordsController::class, 'store'])->name('v1.users.production-records.store')->scopeBindings();
    Route::put('/users/{user}/production-records/{production_record}', [UserProductionRecordsController::class, 'replace'])->name('v1.users.production-records.replace')->scopeBindings();
    Route::patch('/users/{user}/production-records/{production_record}', [UserProductionRecordsController::class, 'update'])->name('v1.users.production-records.update')->scopeBindings();
    Route::delete('/users/{user}/production-records/{production_record}', [UserProductionRecordsController::class, 'destroy'])->name('v1.users.production-records.destroy')->scopeBindings();

    // Nested user reports
    Route::get('/users/{user}/reports', [UserReportsController::class, 'index'])->name('v1.users.reports.index')->scopeBindings();
    Route::post('/users/{user}/reports', [UserReportsController::class, 'store'])->name('v1.users.reports.store')->scopeBindings();
    Route::delete('/users/{user}/reports/{report}', [UserReportsController::class, 'destroy'])->name('v1.users.reports.destroy')->scopeBindings();
});
