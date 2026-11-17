<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            // Report identification
            $table->string('report_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Sample information
            $table->string('rice_variety')->nullable();
            $table->decimal('sample_weight_kg', 8, 3)->nullable();
            $table->date('harvest_date')->nullable();
            $table->string('origin_location')->nullable();

            // AI assessment results - grain quality metrics (percentages)
            $table->decimal('whole_grain_percentage', 5, 2)->nullable();
            $table->decimal('broken_grain_percentage', 5, 2)->nullable();
            $table->decimal('chalky_grain_percentage', 5, 2)->nullable();
            $table->decimal('discolored_grain_percentage', 5, 2)->nullable();
            $table->decimal('moisture_content_percentage', 5, 2)->nullable();
            $table->decimal('impurity_percentage', 5, 2)->nullable();

            // AI quality grading
            $table->enum('quality_grade', ['Grade A', 'Grade B', 'Grade C', 'Substandard', 'Rejected'])->nullable();
            $table->decimal('overall_quality_score', 5, 2)->nullable();

            // Milling decision support
            $table->enum('milling_recommendation', [
                'Full Milling',
                'Partial Milling',
                'Whitening Only',
                'Reject - Not Suitable for Milling',
            ])->nullable();
            $table->decimal('expected_milling_recovery_percentage', 5, 2)->nullable();
            $table->text('milling_notes')->nullable();

            // Image reference
            $table->string('image_path')->nullable();

            // Status
            $table->enum('status', ['Pending', 'Assessed', 'Approved', 'Rejected'])->default('Pending');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
