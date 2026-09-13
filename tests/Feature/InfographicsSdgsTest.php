<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageSdgsGoalScore;
use App\Models\VillageSdgsScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsSdgsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sdgs_uses_latest_published_snapshot_and_same_goal_dataset_for_grid_and_chart(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->snapshot($village, 2025, 54.76, true, 'Data SDGs Desa 2025', [1 => 55.27, 2 => 43.92], 'catatan-rahasia');
        $this->snapshot($village, 2026, 99.99, false, 'Draf', [1 => 99.93]);
        $otherVillage = $this->createVillage('desa-lain');
        $this->snapshot($otherVillage, 2027, 88, true, 'Desa Lain', [1 => 88]);

        $this->get('/infografis?tab=sdgs')
            ->assertOk()
            ->assertSee('54,76')
            ->assertSee('Data Tahun 2025')
            ->assertSee('Sumber data tercatat: Data SDGs Desa 2025')
            ->assertDontSee('Sumber Resmi:')
            ->assertSee('Desa Tanpa Kemiskinan')
            ->assertSee('55,27')
            ->assertSee('43,92')
            ->assertSee('Belum tersedia')
            ->assertSee('sdgsGoalsChart')
            ->assertSee('G1')
            ->assertDontSee('99,99')
            ->assertDontSee('88,00')
            ->assertDontSee('catatan-rahasia');
    }

    public function test_sdgs_selected_year_is_exact_and_never_falls_back_or_mixes_goal_years(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->snapshot($village, 2026, 54.76, true, 'Tahun 2026', [1 => 55.27]);
        $this->snapshot($village, 2025, 60, true, 'Tahun 2025', [2 => 88]);

        $this->get('/infografis?tab=sdgs&year=2026')
            ->assertOk()
            ->assertSee('54,76')
            ->assertSee('55,27')
            ->assertDontSee('88,00');

        $this->get('/infografis?tab=sdgs&year=2024')
            ->assertOk()
            ->assertSee('Data SDGs Desa belum tersedia untuk tahun 2024.')
            ->assertDontSee('54,76')
            ->assertDontSee('88,00')
            ->assertDontSee('sdgsGoalsChart');
    }

    public function test_sdgs_year_options_are_published_only(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->snapshot($village, 2026, 50, false, 'Draf', [1 => 70]);
        $this->snapshot($village, 2025, 40, true, null, [1 => 60]);

        $this->get('/infografis?tab=sdgs')
            ->assertOk()
            ->assertSee('value="2025"', false)
            ->assertDontSee('value="2026"', false)
            ->assertDontSee('Sumber:');
    }

    public function test_public_sdgs_shows_official_provenance_only_for_official_import(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->snapshot($village, 2026, 54.76, true, 'Catatan internal', [1 => 55.27], null, [
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_VERIFIED,
            'authority' => 'Kementerian Desa',
            'official_reference' => 'SID Kemendesa Tahun 2026',
        ]);

        $this->get('/infografis?tab=sdgs')
            ->assertOk()
            ->assertSee('Sumber Resmi:')
            ->assertSee('Kementerian Desa')
            ->assertSee('Referensi Resmi:')
            ->assertSee('SID Kemendesa Tahun 2026')
            ->assertDontSee('Sumber data tercatat: Catatan internal');
    }

    public function test_public_sdgs_calls_calculated_data_a_result_not_an_official_source(): void
    {
        $village = $this->createVillage('desa-utama');
        $standard = \App\Models\SdgsStandard::query()->create([
            'code' => 'sid-sdgs', 'version' => 'test-2026', 'name' => 'Standard Uji', 'authority' => 'Otoritas Uji',
        ]);
        $run = \App\Models\VillageSdgsCalculationRun::query()->create([
            'village_id' => $village->id, 'sdgs_standard_id' => $standard->id, 'year' => 2026,
            'status' => \App\Models\VillageSdgsCalculationRun::STATUS_COMPLETED,
            'metadata_status' => \App\Models\SdgsStandard::METADATA_STATUS_VERIFIED,
            'completeness_status' => \App\Models\VillageSdgsCalculationRun::COMPLETENESS_COMPLETE,
        ]);
        $this->snapshot($village, 2026, 54.76, true, 'Catatan internal', [1 => 55.27], null, [
            'score_mode' => VillageSdgsScore::SCORE_MODE_CALCULATED,
            'provenance_status' => VillageSdgsScore::PROVENANCE_STATUS_DOCUMENTED,
            'sdgs_standard_id' => $standard->id,
            'calculation_run_id' => $run->id,
        ]);

        $this->get('/infografis?tab=sdgs')
            ->assertOk()
            ->assertSee('Hasil Perhitungan Data Desa')
            ->assertDontSee('Sumber Resmi:');
    }

    public function test_public_sdgs_escapes_operator_entered_provenance_text(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->snapshot($village, 2026, 54.76, true, 'Catatan internal', [1 => 55.27], null, [
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'authority' => '<script>alert(1)</script>',
            'official_reference' => '<img src=x onerror=alert(1)>',
        ]);
        $this->snapshot($village, 2025, 50, true, '<script>source()</script>', [1 => 50]);

        $this->get('/infografis?tab=sdgs&year=2026')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);

        $this->get('/infografis?tab=sdgs&year=2025')
            ->assertOk()
            ->assertSee('&lt;script&gt;source()&lt;/script&gt;', false)
            ->assertDontSee('<script>source()</script>', false);
    }

    private function createVillage(string $slug): Village
    {
        return Village::query()->create([
            'name' => ucfirst(str_replace('-', ' ', $slug)), 'slug' => $slug, 'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji No. 1',
        ]);
    }

    private function snapshot(Village $village, int $year, float $overall, bool $published, ?string $source, array $goals, ?string $notes = null, array $provenance = []): VillageSdgsScore
    {
        $snapshot = VillageSdgsScore::query()->create([
            'village_id' => $village->id, 'year' => $year, 'overall_score' => $overall, 'source' => $source,
            'notes' => $notes, 'is_published' => $published, 'published_at' => $published ? now() : null,
            ...$provenance,
        ]);
        foreach ($goals as $goalNumber => $score) {
            VillageSdgsGoalScore::query()->create(['village_sdgs_score_id' => $snapshot->id, 'goal_number' => $goalNumber, 'score' => $score]);
        }

        return $snapshot;
    }
}
