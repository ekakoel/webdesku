<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageInfographicItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_tab_only_exposes_published_current_village_disease_aggregates(): void
    {
        $village = $this->createVillage('desa-utama');
        $otherVillage = $this->createVillage('desa-lain');
        $this->disease($village, 'Demam Berdarah', 12, 2026, notes: 'catatan-internal-rahasia');
        $this->disease($village, 'TBC', 7, 2026, published: false);
        $this->disease($otherVillage, 'ISPA Desa Lain', 9, 2026);
        VillageInfographicItem::query()->create([
            'village_id' => $village->id, 'category' => 'kesehatan_sosial', 'year' => 2026,
            'title' => 'Indikator Umum', 'value' => '99', 'unit' => 'unit', 'is_published' => true, 'published_at' => now(),
        ]);
        VillageAsset::query()->create([
            'village_id' => $village->id, 'name' => 'Puskesmas Bukan Statistik', 'type' => 'kesehatan', 'is_published' => true,
        ]);

        $this->get('/infografis?tab=kesehatan')
            ->assertOk()
            ->assertSee('Ringkasan Kesehatan')
            ->assertSee('Demam Berdarah')
            ->assertSee('12')
            ->assertSee('kasus')
            ->assertSee('Total Kasus Tercatat')
            ->assertDontSee('TBC')
            ->assertDontSee('ISPA Desa Lain')
            ->assertDontSee('Indikator Umum')
            ->assertDontSee('Puskesmas Bukan Statistik')
            ->assertDontSee('catatan-internal-rahasia');
    }

    public function test_health_uses_one_resolved_year_without_cross_year_fallback(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->disease($village, 'DBD 2026', 12, 2026);
        $this->disease($village, 'TBC 2025', 7, 2025);

        $this->get('/infografis?tab=kesehatan')
            ->assertOk()
            ->assertSee('DBD 2026')
            ->assertDontSee('TBC 2025');

        $this->get('/infografis?tab=kesehatan&year=2025')
            ->assertOk()
            ->assertSee('TBC 2025')
            ->assertDontSee('DBD 2026');

        $this->get('/infografis?tab=kesehatan&year=2024')
            ->assertOk()
            ->assertSee('Data penyakit belum tersedia untuk tahun 2024.')
            ->assertDontSee('DBD 2026')
            ->assertDontSee('TBC 2025');
    }

    public function test_health_omits_grand_total_when_units_are_mixed(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->disease($village, 'DBD', 12, 2026, 'kasus');
        $this->disease($village, 'TBC', 7, 2026, 'orang');

        $this->get('/infografis?tab=kesehatan')
            ->assertOk()
            ->assertSee('Jenis Penyakit Tercatat')
            ->assertDontSee('Total Kasus Tercatat');
    }

    private function createVillage(string $slug): Village
    {
        return Village::query()->create([
            'name' => ucfirst(str_replace('-', ' ', $slug)), 'slug' => $slug, 'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji No. 1',
        ]);
    }

    private function disease(Village $village, string $title, int $value, int $year, string $unit = 'kasus', bool $published = true, ?string $notes = null): void
    {
        VillageInfographicItem::query()->create([
            'village_id' => $village->id, 'category' => 'kesehatan_penyakit', 'year' => $year,
            'title' => $title, 'value' => (string) $value, 'unit' => $unit, 'notes' => $notes,
            'is_published' => $published, 'published_at' => $published ? now() : null,
        ]);
    }
}
