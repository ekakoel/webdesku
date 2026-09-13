<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_sdgs_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('overall_score', 8, 2);
            $table->string('source', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'year'], 'village_sdgs_scores_village_year_unique');
            $table->index(['village_id', 'is_published', 'year'], 'village_sdgs_scores_public_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_sdgs_scores');
    }
};
