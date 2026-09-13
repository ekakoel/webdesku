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
        Schema::create('village_sdgs_calculation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sdgs_standard_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('status', 30)->default('pending');
            $table->string('metadata_status', 30)->default('incomplete');
            $table->string('completeness_status', 40)->default('standard_metadata_incomplete');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->json('source_snapshot')->nullable();
            $table->json('result_snapshot')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['village_id', 'sdgs_standard_id', 'year'], 'village_sdgs_run_scope_idx');
            $table->index(['status', 'completeness_status'], 'village_sdgs_run_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('village_sdgs_calculation_runs');
    }
};
