<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sdgs_standard_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sdgs_standard_id')->constrained()->cascadeOnDelete();
            $table->string('goal_code', 100);
            $table->unsignedSmallInteger('goal_number')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['sdgs_standard_id', 'goal_code'], 'sdgs_standard_goals_standard_code_unique');
            $table->unique(['sdgs_standard_id', 'goal_number'], 'sdgs_standard_goals_standard_number_unique');
            $table->index(['sdgs_standard_id', 'sort_order'], 'sdgs_standard_goals_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdgs_standard_goals');
    }
};
