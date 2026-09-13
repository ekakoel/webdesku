<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('village_sdgs_scores')
            ->where(function ($query): void {
                $query->whereNull('score_mode')->orWhere('score_mode', '');
            })
            ->update([
                'score_mode' => 'legacy_unverified',
                'provenance_status' => 'legacy_unverified',
            ]);

        DB::table('village_sdgs_scores')
            ->where('score_mode', 'legacy_unverified')
            ->where(function ($query): void {
                $query->whereNull('provenance_status')->orWhere('provenance_status', '');
            })
            ->update(['provenance_status' => 'legacy_unverified']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Classification is intentionally preserved: it cannot be safely inferred again.
    }
};
