<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_sdgs_goal_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_sdgs_score_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('goal_number');
            $table->decimal('score', 8, 2);
            $table->timestamps();

            $table->unique(['village_sdgs_score_id', 'goal_number'], 'village_sdgs_goal_scores_snapshot_goal_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_sdgs_goal_scores');
    }
};
