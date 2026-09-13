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
        Schema::table('village_sdgs_scores', function (Blueprint $table) {
            $table->string('score_mode', 30)->default('legacy_unverified');
            $table->foreignId('sdgs_standard_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('calculation_run_id')->nullable()->constrained('village_sdgs_calculation_runs')->restrictOnDelete();
            $table->string('authority', 255)->nullable();
            $table->string('official_reference', 255)->nullable();
            $table->string('source_version', 255)->nullable();
            $table->date('source_date')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('provenance_status', 30)->default('legacy_unverified');

            $table->index(['village_id', 'year', 'score_mode'], 'village_sdgs_score_mode_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('village_sdgs_scores', function (Blueprint $table) {
            $table->dropIndex('village_sdgs_score_mode_idx');
            $table->dropConstrainedForeignId('calculation_run_id');
            $table->dropConstrainedForeignId('sdgs_standard_id');
            $table->dropColumn([
                'score_mode',
                'authority',
                'official_reference',
                'source_version',
                'source_date',
                'verified_at',
                'provenance_status',
            ]);
        });
    }
};
