<?php

namespace App\Providers;

use App\Models\AiAnalysis;
use App\Models\GrainAssessment;
use App\Models\MillingRecord;
use App\Models\Product;
use App\Models\ProductionRecord;
use App\Models\Report;
use App\Models\User;
use App\Policies\V1\AiAnalysisPolicy;
use App\Policies\V1\GrainAssessmentPolicy;
use App\Policies\V1\MillingRecordPolicy;
use App\Policies\V1\ProductPolicy;
use App\Policies\V1\ProductionRecordPolicy;
use App\Policies\V1\ReportPolicy;
use App\Policies\V1\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(GrainAssessment::class, GrainAssessmentPolicy::class);
        Gate::policy(AiAnalysis::class, AiAnalysisPolicy::class);
        Gate::policy(MillingRecord::class, MillingRecordPolicy::class);
        Gate::policy(ProductionRecord::class, ProductionRecordPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
    }
}
