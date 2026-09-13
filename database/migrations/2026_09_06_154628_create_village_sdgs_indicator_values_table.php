<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_sdgs_indicator_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sdgs_indicator_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('value', 16, 6)->nullable();
            $table->decimal('numerator', 16, 6)->nullable();
            $table->decimal('denominator', 16, 6)->nullable();
            $table->string('source_key', 100);
            $table->string('source_type', 30)->default('domain_snapshot');
            $table->string('source_reference', 255)->nullable();
            $table->string('calculation_status', 40)->default('missing_metadata');
            $table->json('source_lineage_snapshot')->nullable();
            $table->timestamp('observed_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'sdgs_indicator_id', 'year'], 'village_sdgs_indicator_value_unique');
            $table->index(['sdgs_indicator_id', 'year'], 'village_sdgs_indicator_value_indicator_year_idx');
            $table->index(['source_key', 'calculation_status'], 'village_sdgs_indicator_value_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_sdgs_indicator_values');
    }
};
