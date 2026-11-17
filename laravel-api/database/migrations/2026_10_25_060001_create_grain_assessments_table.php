<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grain_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('rice_variety')->nullable();
            $table->decimal('sample_weight_kg', 8, 3);
            $table->date('harvest_date')->nullable();
            $table->string('origin_location')->nullable();
            $table->string('image_path')->nullable();

            // Physical quality metrics (percentages)
            $table->decimal('whole_grain_percentage', 5, 2)->nullable();
            $table->decimal('broken_grain_percentage', 5, 2)->nullable();
            $table->decimal('chalky_grain_percentage', 5, 2)->nullable();
            $table->decimal('discolored_grain_percentage', 5, 2)->nullable();
            $table->decimal('moisture_content_percentage', 5, 2)->nullable();
            $table->decimal('impurity_percentage', 5, 2)->nullable();
            $table->decimal('defective_grain_percentage', 5, 2)->nullable();

            // Overall result
            $table->enum('quality_grade', ['Grade A', 'Grade B', 'Grade C', 'Substandard', 'Rejected'])->nullable();
            $table->enum('status', ['Pending', 'Assessed', 'Approved', 'Rejected'])->default('Pending');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grain_assessments');
    }
};
