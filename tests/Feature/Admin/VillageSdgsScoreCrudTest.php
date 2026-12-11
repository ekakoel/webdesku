<?php

namespace Tests\Feature\Admin;

use App\Models\SdgsStandard;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageSdgsCalculationRun;
use App\Models\VillageSdgsGoalScore;
use App\Models\VillageSdgsScore;
use App\Support\SdgsGoals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageSdgsScoreCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_manage_a_partial_published_sdgs_snapshot(): void
    {
        [$village, $user] = $this->villageAndAparat();

        $this->actingAs($user)->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2026, 'overall_score' => '54.76', 'source' => 'Data SDGs Desa 2026', 'notes' => 'Internal',
            'is_published' => true, 'goals' => [1 => '55.27', 2 => '0', 3 => '', 18 => '74.03'],
        ])->assertRedirect(route('admin.village-sdgs-scores.index'));

        $snapshot = VillageSdgsScore::query()->with('goalScores')->firstOrFail();
        $this->assertSame($village->id, $snapshot->village_id);
        $this->assertSame('54.76', $snapshot->overall_score);
        $this->assertSame('Data SDGs Desa 2026', $snapshot->source);
        $this->assertSame(VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED, $snapshot->score_mode);
        $this->assertSame(VillageSdgsScore::PROVENANCE_STATUS_LEGACY_UNVERIFIED, $snapshot->provenance_status);
        $this->assertTrue($snapshot->is_published);
        $this->assertNotNull($snapshot->published_at);
        $this->assertSame(3, $snapshot->goalScores->count());
        $this->assertDatabaseMissing('village_sdgs_goal_scores', ['village_sdgs_score_id' => $snapshot->id, 'goal_number' => 3]);
        $this->assertDatabaseHas('village_sdgs_goal_scores', ['village_sdgs_score_id' => $snapshot->id, 'goal_number' => 2, 'score' => 0]);

        $this->actingAs($user)->get(route('admin.village-sdgs-scores.index'))
            ->assertOk()
            ->assertSee('Kelola SDGs Desa')
            ->assertSee('Belum Terverifikasi')
            ->assertSee('3 / 18 Goal terisi')
            ->assertSee('Data SDGs Desa 2026');

        $this->actingAs($user)->put(route('admin.village-sdgs-scores.update', $snapshot), [
            'year' => 2026, 'overall_score' => '60.00', 'source' => 'Pemerintah Desa', 'is_published' => false,
            'goals' => [1 => '60.50', 2 => '', 18 => '74.03'],
        ])->assertRedirect(route('admin.village-sdgs-scores.index'));

        $snapshot->refresh();
        $this->assertSame('60.00', $snapshot->overall_score);
        $this->assertFalse($snapshot->is_published);
        $this->assertNull($snapshot->published_at);
        $this->assertDatabaseHas('village_sdgs_goal_scores', ['village_sdgs_score_id' => $snapshot->id, 'goal_number' => 1, 'score' => '60.50']);
        $this->assertDatabaseMissing('village_sdgs_goal_scores', ['village_sdgs_score_id' => $snapshot->id, 'goal_number' => 2]);
    }

    public function test_sdgs_validation_and_village_scope_are_enforced(): void
    {
        [, $user] = $this->villageAndAparat();
        $this->actingAs($user)->from(route('admin.village-sdgs-scores.create'))->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2026, 'overall_score' => '-1', 'goals' => [19 => '1', 1 => '-1'],
        ])->assertSessionHasErrors(['overall_score', 'goals.1', 'goals']);

        $this->actingAs($user)->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2026, 'overall_score' => '50', 'goals' => [],
        ])->assertRedirect(route('admin.village-sdgs-scores.index'));
        $this->actingAs($user)->from(route('admin.village-sdgs-scores.create'))->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2026, 'overall_score' => '51', 'goals' => [],
        ])->assertSessionHasErrors('year');

        $otherVillage = Village::query()->create($this->villageAttributes('desa-lain', 'Desa Lain'));
        $otherSnapshot = VillageSdgsScore::query()->create(['village_id' => $otherVillage->id, 'year' => 2025, 'overall_score' => 40]);
        $this->actingAs($user)->get(route('admin.village-sdgs-scores.edit', $otherSnapshot))->assertNotFound();
        $this->actingAs($user)->delete(route('admin.village-sdgs-scores.destroy', $otherSnapshot))->assertNotFound();
    }

    public function test_goal_mapping_and_quality_average_do_not_replace_official_score(): void
    {
        [$village, $user] = $this->villageAndAparat();
        $snapshot = VillageSdgsScore::query()->create(['village_id' => $village->id, 'year' => 2026, 'overall_score' => 75]);
        foreach (SdgsGoals::numbers() as $goalNumber) {
            VillageSdgsGoalScore::query()->create(['village_sdgs_score_id' => $snapshot->id, 'goal_number' => $goalNumber, 'score' => 50]);
        }

        $snapshot->load('goalScores');
        $this->assertCount(18, SdgsGoals::all());
        $this->assertSame(50.0, $snapshot->calculatedGoalAverage());
        $this->assertSame('75.00', $snapshot->overall_score);

        $this->actingAs($user)->get(route('admin.village-sdgs-scores.create'))
            ->assertOk()
            ->assertSee('Goal 1')
            ->assertSee('Goal 18');
    }

    public function test_official_import_requires_authority_and_official_reference(): void
    {
        [, $user] = $this->villageAndAparat();

        $this->actingAs($user)->from(route('admin.village-sdgs-scores.create'))->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2026,
            'overall_score' => '54.76',
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
        ])->assertSessionHasErrors(['authority', 'official_reference']);
    }

    public function test_official_import_saves_verified_provenance_and_manual_modes_reject_calculated(): void
    {
        [$village, $user] = $this->villageAndAparat();

        $this->actingAs($user)->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2026,
            'overall_score' => '54.76',
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'authority' => 'Kementerian Desa',
            'official_reference' => 'SID Kemendesa Tahun 2026',
            'source_version' => 'SDGs Desa 2026',
            'source_date' => '2026-08-31',
            'goals' => [1 => '55.27', 2 => ''],
        ])->assertRedirect(route('admin.village-sdgs-scores.index'));

        $score = VillageSdgsScore::query()->firstOrFail();
        $this->assertSame($village->id, $score->village_id);
        $this->assertSame(VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT, $score->score_mode);
        $this->assertSame(VillageSdgsScore::PROVENANCE_STATUS_VERIFIED, $score->provenance_status);
        $this->assertSame('Kementerian Desa', $score->authority);
        $this->assertSame('SID Kemendesa Tahun 2026', $score->official_reference);
        $this->assertSame('SDGs Desa 2026', $score->source_version);
        $this->assertSame('2026-08-31', $score->source_date?->toDateString());
        $this->assertNotNull($score->verified_at);
        $this->assertDatabaseMissing('village_sdgs_goal_scores', ['village_sdgs_score_id' => $score->id, 'goal_number' => 2]);

        $this->actingAs($user)->get(route('admin.village-sdgs-scores.index'))
            ->assertOk()
            ->assertSee('Data Resmi Pemerintah');

        $this->actingAs($user)->from(route('admin.village-sdgs-scores.create'))->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2027,
            'overall_score' => '60',
            'score_mode' => VillageSdgsScore::SCORE_MODE_CALCULATED,
        ])->assertSessionHasErrors('score_mode');
        $this->actingAs($user)->from(route('admin.village-sdgs-scores.create'))->post(route('admin.village-sdgs-scores.store'), [
            'year' => 2028,
            'overall_score' => '60',
            'score_mode' => 'untrusted_mode',
        ])->assertSessionHasErrors('score_mode');
    }

    public function test_legacy_to_official_transition_requires_provenance_and_downgrade_clears_it(): void
    {
        [$village, $user] = $this->villageAndAparat();
        $score = VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => 2026,
            'overall_score' => 54.76,
            'source' => 'Catatan operator',
        ]);

        $this->actingAs($user)->put(route('admin.village-sdgs-scores.update', $score), [
            'year' => 2026,
            'overall_score' => '54.76',
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'source' => 'Catatan operator',
            'authority' => 'Kementerian Desa',
            'official_reference' => 'Dokumen resmi 2026',
            'source_version' => '2026.1',
            'source_date' => '2026-08-31',
        ])->assertRedirect(route('admin.village-sdgs-scores.index'));

        $score->refresh();
        $this->assertSame(VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT, $score->score_mode);
        $this->assertSame('Kementerian Desa', $score->authority);

        $this->actingAs($user)->put(route('admin.village-sdgs-scores.update', $score), [
            'year' => 2026,
            'overall_score' => '54.76',
            'score_mode' => VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED,
            'source' => 'Catatan operator',
        ])->assertRedirect(route('admin.village-sdgs-scores.index'));

        $score->refresh();
        $this->assertSame(VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED, $score->score_mode);
        $this->assertSame(VillageSdgsScore::PROVENANCE_STATUS_LEGACY_UNVERIFIED, $score->provenance_status);
        $this->assertNull($score->authority);
        $this->assertNull($score->official_reference);
        $this->assertNull($score->source_version);
        $this->assertNull($score->source_date);
        $this->assertNull($score->verified_at);
    }

    public function test_calculated_score_is_read_only_in_the_manual_admin_workflow(): void
    {
        [$village, $user] = $this->villageAndAparat();
        $standard = SdgsStandard::query()->create([
            'code' => 'sid-sdgs', 'version' => 'test-2026', 'name' => 'Standard Uji', 'authority' => 'Otoritas Uji',
        ]);
        $run = VillageSdgsCalculationRun::query()->create([
            'village_id' => $village->id, 'sdgs_standard_id' => $standard->id, 'year' => 2026,
            'status' => VillageSdgsCalculationRun::STATUS_COMPLETED,
            'metadata_status' => SdgsStandard::METADATA_STATUS_VERIFIED,
            'completeness_status' => VillageSdgsCalculationRun::COMPLETENESS_COMPLETE,
        ]);
        $score = VillageSdgsScore::query()->create([
            'village_id' => $village->id, 'year' => 2026, 'overall_score' => 60,
            'score_mode' => VillageSdgsScore::SCORE_MODE_CALCULATED,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_DOCUMENTED,
            'sdgs_standard_id' => $standard->id, 'calculation_run_id' => $run->id,
        ]);

        $this->actingAs($user)->get(route('admin.village-sdgs-scores.edit', $score))
            ->assertOk()
            ->assertSee('Hasil Perhitungan Sistem')
            ->assertDontSee('Data Manual / Belum Terverifikasi');
        $this->actingAs($user)->get(route('admin.village-sdgs-scores.index'))
            ->assertOk()
            ->assertSee('Hasil Perhitungan Sistem');
        $this->actingAs($user)->get(route('admin.village-sdgs-scores.create'))
            ->assertOk()
            ->assertSee('Mode Data')
            ->assertSee('Contoh: Kementerian Desa')
            ->assertSee('Kosongkan jika skor Goal belum tersedia.');
        $this->actingAs($user)->put(route('admin.village-sdgs-scores.update', $score), [
            'year' => 2026, 'overall_score' => '1', 'score_mode' => VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED,
        ])->assertForbidden();
    }

    private function villageAndAparat(): array
    {
        return [Village::query()->create($this->villageAttributes('desa-uji', 'Desa Uji')), User::factory()->create(['role' => 'operator'])];
    }

    private function villageAttributes(string $slug, string $name): array
    {
        return ['name' => $name, 'slug' => $slug, 'district' => 'Kecamatan Uji', 'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji'];
    }
}
