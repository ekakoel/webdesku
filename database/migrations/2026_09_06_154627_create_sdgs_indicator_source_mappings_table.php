<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sdgs_indicator_source_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sdgs_indicator_id')->constrained()->cascadeOnDelete();
            $table->string('source_key', 100);
            $table->string('mapping_status', 30)->default('unmapped');
            $table->json('field_mapping')->nullable();
            $table->text('transformation_definition')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['sdgs_indicator_id', 'source_key'], 'sdgs_indicator_source_mapping_unique');
            $table->index(['source_key', 'mapping_status'], 'sdgs_indicator_source_mapping_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdgs_indicator_source_mappings');
    }
};
