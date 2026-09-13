<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sdgs_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sdgs_standard_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sdgs_standard_goal_id')->constrained()->cascadeOnDelete();
            $table->string('indicator_code', 120);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 80)->nullable();
            $table->string('direction', 50)->nullable();
            $table->text('numerator_definition')->nullable();
            $table->text('denominator_definition')->nullable();
            $table->text('formula_definition')->nullable();
            $table->decimal('weight', 12, 6)->nullable();
            $table->json('metadata')->nullable();
            $table->string('authority_reference', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('metadata_status', 30)->default('incomplete');
            $table->timestamps();

            $table->unique(['sdgs_standard_id', 'indicator_code'], 'sdgs_indicators_standard_code_unique');
            $table->index(['sdgs_standard_goal_id', 'sort_order'], 'sdgs_indicators_goal_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdgs_indicators');
    }
};
