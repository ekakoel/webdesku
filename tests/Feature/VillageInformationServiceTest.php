<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageInfographicItem;
use App\Models\VillagePopulation;
use App\Models\VillageSdgsGoalScore;
use App\Models\VillageSdgsScore;
use App\Services\VillageInformationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageInformationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_normalizes_default_alias_and_unknown_tabs_and_keeps_the_blade_payload_contract(): void
    {
        $village = $this->createVillage('desa-utama');
        $service = app(VillageInformationService::class);

        $default = $service->build($village, []);
        $alias = $service->build($village, ['tab' => 'penduduk']);
        $unknown = $service->build($village, ['tab' => 'tidak-ada']);

        $this->assertSame('kependudukan', $default['tab']);
        $this->assertSame('kependudukan', $alias['tab']);
        $this->assertSame('kependudukan', $unknown['tab']);
        $this->assertArrayHasKey('assets', $default);
        $this->assertArrayHasKey('populationSummary', $default);
        $this->assertArrayHasKey('geographyData', $default);
        $this->assertArrayHasKey('infrastructureData', $default);
        $this->assertArrayHasKey('economyData', $default);
        $this->assertArrayHasKey('governmentData', $default);
        $this->assertArrayHasKey('healthData', $default);
        $this->assertArrayHasKey('sdgsData', $default);
        $this->assertSame([
            'geografi', 'kependudukan', 'infrastruktur', 'ekonomi', 'pemerintahan', 'kesehatan', 'sdgs', 'aset',
        ], array_keys($default['tabs']));
    }

    public function test_population_uses_the_explicit_year_without_fallback_and_isolated_village_data(): void
    {
        $village = $this->createVillage('desa-utama');
        $otherVillage = $this->createVillage('desa-lain');
        $this->population($village, 2026, 120, 130);
        $this->population($otherVillage, 2026, 999, 999);
        $service = app(VillageInformationService::class);

        $unavailable = $service->build($village, ['tab' => 'kependudukan', 'year' => 2025]);
        $available = $service->build($village, ['tab' => 'kependudukan', 'year' => 2026]);

        $this->assertSame(2025, $unavailable['selectedPopulationYear']);
        $this->assertSame(2025, $unavailable['resolvedPopulationYear']);
        $this->assertNull($unavailable['latestPopulation']);
        $this->assertFalse($unavailable['populationSummary']['available']);
        $this->assertCount(0, $unavailable['populationVisibleRows']);
        $this->assertCount(1, $available['populationVisibleRows']);
        $this->assertSame(120, $available['latestPopulation']->male);
        $this->assertSame(130, $available['latestPopulation']->female);
    }

    public function test_economy_uses_one_selected_year_for_both_sections_and_excludes_drafts(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->indicator($village, 'ekonomi_jps', 2026, 'JPS 2026', '125', 'KK');
        $this->indicator($village, 'ekonomi_koperasi', 2026, 'Koperasi 2026', '3', 'unit');
        $this->indicator($village, 'ekonomi_jps', 2026, 'JPS Draf', '99', 'KK', false);
        $this->indicator($village, 'ekonomi_koperasi', 2025, 'Koperasi Lama', '5', 'unit');

        $data = app(VillageInformationService::class)->build($village, ['tab' => 'ekonomi', 'year' => 2026]);

        $this->assertSame(2026, $data['economyData']['resolved_year']);
        $this->assertSame(['JPS 2026'], $data['economyData']['jps_items']->pluck('title')->all());
        $this->assertSame(['Koperasi 2026'], $data['economyData']['cooperative_items']->pluck('title')->all());
    }

    public function test_health_keeps_an_explicit_unavailable_year_empty(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->indicator($village, 'kesehatan_penyakit', 2026, 'Demam Berdarah', '12', 'kasus');

        $data = app(VillageInformationService::class)->build($village, ['tab' => 'kesehatan', 'year' => 2025]);

        $this->assertSame(2025, $data['healthData']['resolved_year']);
        $this->assertCount(0, $data['healthData']['items']);
        $this->assertNull($data['healthData']['total_cases']);
    }

    public function test_sdgs_uses_published_snapshot_only_preserves_missing_goals_and_has_no_year_fallback(): void
    {
        $village = $this->createVillage('desa-utama');
        $otherVillage = $this->createVillage('desa-lain');
        $published = $this->sdgsSnapshot($village, 2026, 54.76, true, [1 => 55.27]);
        $this->sdgsSnapshot($village, 2027, 99.99, false, [1 => 99.99]);
        $this->sdgsSnapshot($otherVillage, 2028, 88, true, [1 => 88]);
        $service = app(VillageInformationService::class);

        $unavailable = $service->build($village, ['tab' => 'sdgs', 'year' => 2025]);
        $data = $service->build($village, ['tab' => 'sdgs']);

        $this->assertSame(2025, $unavailable['sdgsData']['resolved_year']);
        $this->assertNull($unavailable['sdgsData']['overall_score']);
        $this->assertSame([2026], $data['sdgsData']['years']->all());
        $this->assertSame(2026, $data['sdgsData']['resolved_year']);
        $this->assertSame(54.76, $data['sdgsData']['overall_score']);
        $this->assertSame(55.27, $data['sdgsData']['goals']->firstWhere('number', 1)['score']);
        $this->assertTrue($data['sdgsData']['goals']->firstWhere('number', 1)['available']);
        $this->assertNull($data['sdgsData']['goals']->firstWhere('number', 2)['score']);
        $this->assertFalse($data['sdgsData']['goals']->firstWhere('number', 2)['available']);
        $this->assertSame($published->id, VillageSdgsGoalScore::query()->first()->village_sdgs_score_id);
    }

    private function createVillage(string $slug): Village
    {
        return Village::query()->create([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji No. 1',
        ]);
    }

    private function population(Village $village, int $year, int $male, int $female): void
    {
        VillagePopulation::query()->create([
            'village_id' => $village->id,
            'year' => $year,
            'male' => $male,
            'female' => $female,
            'households' => 50,
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    private function indicator(Village $village, string $category, int $year, string $title, string $value, string $unit, bool $published = true): void
    {
        VillageInfographicItem::query()->create([
            'village_id' => $village->id,
            'category' => $category,
            'year' => $year,
            'title' => $title,
            'value' => $value,
            'unit' => $unit,
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }

    private function sdgsSnapshot(Village $village, int $year, float $overallScore, bool $published, array $goals): VillageSdgsScore
    {
        $snapshot = VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => $year,
            'overall_score' => $overallScore,
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);

        foreach ($goals as $goalNumber => $score) {
            VillageSdgsGoalScore::query()->create([
                'village_sdgs_score_id' => $snapshot->id,
                'goal_number' => $goalNumber,
                'score' => $score,
            ]);
        }

        return $snapshot;
    }
}
