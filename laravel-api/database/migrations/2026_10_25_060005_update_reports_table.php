<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rebuilds the reports table to serve as saved/generated report history
 * per the Reports Analytics Module spec. The previous reports table
 * (grain assessment per-record) is replaced by grain_assessments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reports');

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generated_by')->constrained('users')->cascadeOnDelete();

            $table->enum('report_type', [
                'grain_quality',
                'ai_analysis',
                'milling_performance',
                'production_analytics',
                'full_summary',
            ]);

            $table->date('start_date');
            $table->date('end_date');
            $table->json('report_data')->nullable()->comment('Processed analytics snapshot stored as JSON');
            $table->timestamp('generated_at')->useCurrent();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
