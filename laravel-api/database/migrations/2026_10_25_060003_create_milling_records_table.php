<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milling_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grain_assessment_id')->nullable()->constrained()->nullOnDelete();

            $table->string('batch_number')->unique();
            $table->date('milling_date');
            $table->decimal('rice_input_kg', 10, 3)->comment('Raw rice input in kg');
            $table->decimal('milled_output_kg', 10, 3)->comment('Milled rice output in kg');

            // Computed: (milled_output_kg / rice_input_kg) * 100
            $table->decimal('milling_recovery_rate', 5, 2)->nullable()->comment('Percentage');

            $table->string('rice_variety')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['Pending', 'Completed', 'Cancelled'])->default('Pending');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milling_records');
    }
};
