<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grain_assessment_id')->constrained()->cascadeOnDelete();

            // AI output
            $table->enum('ai_quality_grade', ['Grade A', 'Grade B', 'Grade C', 'Substandard', 'Rejected']);
            $table->decimal('confidence_score', 5, 2)->comment('0.00 – 100.00 percent');
            $table->json('detected_defects')->nullable()->comment('Array of defect labels detected by AI');
            $table->json('grade_distribution')->nullable()->comment('Percentage breakdown per grade detected');

            // Milling recommendation from AI
            $table->enum('milling_recommendation', [
                'Full Milling',
                'Partial Milling',
                'Whitening Only',
                'Reject - Not Suitable for Milling',
            ])->nullable();
            $table->decimal('expected_milling_recovery_percentage', 5, 2)->nullable();
            $table->text('ai_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_analyses');
    }
};
