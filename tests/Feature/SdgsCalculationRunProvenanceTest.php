<?php

namespace Tests\Feature;

use App\Models\SdgsStandard;
use App\Models\Village;
use App\Models\VillageSdgsCalculationRun;
use App\Models\VillageSdgsGoalScore;
use App\Models\VillageSdgsScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SdgsCalculationRunProvenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculation_run_preserves_aggregate_snapshots_and_completed_run_is_immutable(): void
    {
        [$village, $standard] = $this->villageAndStandard();
        $run = VillageSdgsCalculationRun::query()->create([
            'village_id' => $village->id,
            'sdgs_standard_id' => $standard->id,
            'year' => 2026,
            'status' => VillageSdgsCalculationRun::STATUS_COMPLETED,
            'metadata_status' => SdgsStandard::METADATA_STATUS_VERIFIED,
            'completeness_status' => VillageSdgsCalculationRun::COMPLETENESS_PARTIAL,
            'source_snapshot' => ['source_year' => 2026, 'aggregate_scope' => 'village'],
            'result_snapshot' => ['available_indicators' => 7, 'required_indicators' => 10],
            'calculated_at' => now(),
        ]);
        $run->refresh();

        $this->assertTrue($village->sdgsCalculationRuns()->whereKey($run)->exists());
        $this->assertTrue($standard->calculationRuns()->whereKey($run)->exists());
        $this->assertSame(['source_year' => 2026, 'aggregate_scope' => 'village'], $run->source_snapshot);
        $this->assertSame(['available_indicators' => 7, 'required_indicators' => 10], $run->result_snapshot);

        $this->expectException(LogicException::class);
        $run->update(['notes' => 'Tidak boleh mengubah histori completed.']);
    }

    public function test_existing_score_shape_defaults_to_legacy_and_keeps_goal_children_readable(): void
    {
        [$village] = $this->villageAndStandard();
        $score = VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => 2026,
            'overall_score' => 54.76,
            'source' => 'Snapshot lama',
        ]);
        $goal = VillageSdgsGoalScore::query()->create([
            'village_sdgs_score_id' => $score->id,
            'goal_number' => 1,
            'score' => 55.27,
        ]);
        $score->refresh();

        $this->assertSame(VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED, $score->score_mode);
        $this->assertSame(VillageSdgsScore::PROVENANCE_STATUS_LEGACY_UNVERIFIED, $score->provenance_status);
        $this->assertNull($score->calculation_run_id);
        $this->assertTrue($score->goalScores()->whereKey($goal)->exists());
    }

    public function test_official_import_requires_authority_and_reference_without_a_calculation_run(): void
    {
        [$village] = $this->villageAndStandard();

        $this->expectException(LogicException::class);
        VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => 2026,
            'overall_score' => 54.76,
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_DOCUMENTED,
        ]);
    }

    public function test_documented_official_import_is_distinct_from_a_calculated_score(): void
    {
        [$village] = $this->villageAndStandard();
        $score = VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => 2026,
            'overall_score' => 54.76,
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_DOCUMENTED,
            'authority' => 'Kemendesa',
            'official_reference' => 'Export SDGs Desa 2026',
            'source_version' => '2026.1',
            'source_date' => '2026-08-31',
        ]);

        $this->assertSame(VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT, $score->score_mode);
        $this->assertNull($score->calculation_run_id);
        $this->assertNotSame(VillageSdgsScore::SCORE_MODE_CALCULATED, $score->score_mode);
    }

    public function test_calculated_score_requires_a_completed_matching_run_and_creates_no_score_automatically(): void
    {
        [$village, $standard] = $this->villageAndStandard();
        $run = VillageSdgsCalculationRun::query()->create([
            'village_id' => $village->id,
            'sdgs_standard_id' => $standard->id,
            'year' => 2026,
            'status' => VillageSdgsCalculationRun::STATUS_COMPLETED,
            'metadata_status' => SdgsStandard::METADATA_STATUS_VERIFIED,
            'completeness_status' => VillageSdgsCalculationRun::COMPLETENESS_COMPLETE,
        ]);

        $this->assertDatabaseCount('village_sdgs_scores', 0);

        $score = VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => 2026,
            'overall_score' => 60,
            'score_mode' => VillageSdgsScore::SCORE_MODE_CALCULATED,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_DOCUMENTED,
            'sdgs_standard_id' => $standard->id,
            'calculation_run_id' => $run->id,
        ]);

        $this->assertSame($run->id, $score->calculation_run_id);
        $this->assertTrue($run->scores()->whereKey($score)->exists());
    }

    public function test_calculated_score_rejects_a_run_for_another_year(): void
    {
        [$village, $standard] = $this->villageAndStandard();
        $run = VillageSdgsCalculationRun::query()->create([
            'village_id' => $village->id,
            'sdgs_standard_id' => $standard->id,
            'year' => 2025,
            'status' => VillageSdgsCalculationRun::STATUS_COMPLETED,
            'metadata_status' => SdgsStandard::METADATA_STATUS_VERIFIED,
            'completeness_status' => VillageSdgsCalculationRun::COMPLETENESS_COMPLETE,
        ]);

        $this->expectException(LogicException::class);
        VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => 2026,
            'overall_score' => 60,
            'score_mode' => VillageSdgsScore::SCORE_MODE_CALCULATED,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_DOCUMENTED,
            'sdgs_standard_id' => $standard->id,
            'calculation_run_id' => $run->id,
        ]);
    }

    public function test_calculated_score_rejects_a_missing_run(): void
    {
        [$village, $standard] = $this->villageAndStandard();

        $this->expectException(LogicException::class);
        VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => 2026,
            'overall_score' => 60,
            'score_mode' => VillageSdgsScore::SCORE_MODE_CALCULATED,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_DOCUMENTED,
            'sdgs_standard_id' => $standard->id,
        ]);
    }

    private function villageAndStandard(): array
    {
        $suffix = uniqid();
        $village = Village::query()->create([
            'name' => 'Desa Uji '.$suffix,
            'slug' => 'desa-uji-'.$suffix,
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji',
        ]);
        $standard = SdgsStandard::query()->create([
            'code' => 'sid-sdgs',
            'version' => 'uji-'.$suffix,
            'name' => 'Standard SDGs Uji',
            'authority' => 'Otoritas Uji',
        ]);

        return [$village, $standard];
    }
}
