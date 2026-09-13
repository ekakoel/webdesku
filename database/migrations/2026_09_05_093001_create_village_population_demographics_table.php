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
        Schema::create('village_population_demographics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('dimension', 30);
            $table->string('segment_key', 120);
            $table->string('segment_label', 120)->nullable();
            $table->foreignId('village_hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gender', 20);
            $table->unsignedInteger('value')->default(0);
            $table->string('source', 255)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'year', 'dimension', 'segment_key', 'gender'], 'village_population_demographics_unique');
            $table->index(['village_id', 'year', 'dimension'], 'village_population_demographics_scope_idx');
            $table->index(['is_published', 'sort_order'], 'village_population_demographics_publish_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('village_population_demographics');
    }
};
