<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageHamlet;
use App\Models\VillageInfographicItem;
use App\Models\VillageLandUseArea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsGeographyTest extends TestCase
{
    use RefreshDatabase;

    public function test_geography_uses_published_current_village_data_without_leaking_boundary_or_notes(): void
    {
        $village = $this->createVillage([
            'area_km2' => 12.34,
            'latitude' => -8.6500000,
            'longitude' => 115.2100000,
            'boundary_geojson' => ['private_marker' => 'BOUNDARY_RAHASIA'],
        ]);
        $otherVillage = $this->createVillage(['name' => 'Desa Lain', 'slug' => 'desa-lain']);

        VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Aktif', 'normalized_name' => 'BANJAR AKTIF', 'is_active' => true]);
        VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Nonaktif', 'normalized_name' => 'BANJAR NONAKTIF', 'is_active' => false]);
        VillageHamlet::query()->create(['village_id' => $otherVillage->id, 'name' => 'Banjar Desa Lain', 'normalized_name' => 'BANJAR DESA LAIN', 'is_active' => true]);

        $this->createLandUse($village, 2026, 'Sawah Publik', true);
        $this->createLandUse($village, 2025, 'Kebun Tahun Lama', true);
        $this->createLandUse($village, 2026, 'Lahan Draf', false);
        $this->createLandUse($otherVillage, 2026, 'Lahan Desa Lain', true);

        $this->createClimate($village, 'Suhu Publik', '28', '°C', 2026, true, 'BMKG', 'CATATAN_INTERNAL');
        $this->createClimate($village, 'Elevasi Umum', '75', 'mdpl', null, true);
        $this->createClimate($village, 'Iklim Tahun Lama', '999', 'mm', 2025, true);
        $this->createClimate($village, 'Iklim Draf', '999', 'mm', 2026, false);
        $this->createClimate($otherVillage, 'Iklim Desa Lain', '999', 'mm', 2026, true);
        VillageInfographicItem::query()->create(['village_id' => $village->id, 'category' => 'ekonomi', 'title' => 'Indikator Tidak Terkait', 'value' => '999', 'is_published' => true, 'published_at' => now()]);

        $this->get('/infografis?tab=geografi&year=2026')
            ->assertOk()
            ->assertSeeInOrder(['Ringkasan Wilayah', 'Penggunaan Lahan', 'Lokasi Desa', 'Iklim &amp; Kondisi Geografis'], false)
            ->assertSee('12,34 km²')
            ->assertSee('Jumlah Dusun/Banjar Aktif')
            ->assertSee('>1</td>', false)
            ->assertSee('Sawah Publik')
            ->assertSee('Data penggunaan lahan tahun 2026')
            ->assertSee('-8,6500000, 115,2100000')
            ->assertSee('Suhu Publik')
            ->assertSee('Elevasi Umum')
            ->assertSee('Sumber: BMKG')
            ->assertDontSee('Banjar Nonaktif')
            ->assertDontSee('Kebun Tahun Lama')
            ->assertDontSee('Lahan Draf')
            ->assertDontSee('Lahan Desa Lain')
            ->assertDontSee('Iklim Tahun Lama')
            ->assertDontSee('Iklim Draf')
            ->assertDontSee('Iklim Desa Lain')
            ->assertDontSee('Indikator Tidak Terkait')
            ->assertDontSee('BOUNDARY_RAHASIA')
            ->assertDontSee('CATATAN_INTERNAL');
    }

    public function test_geography_defaults_to_the_latest_annual_dataset_without_cross_year_mixing(): void
    {
        $village = $this->createVillage();
        $this->createLandUse($village, 2025, 'Lahan 2025', true);
        $this->createLandUse($village, 2026, 'Lahan 2026', true);
        $this->createClimate($village, 'Iklim 2025', '1', 'mm', 2025, true);
        $this->createClimate($village, 'Iklim 2026', '2', 'mm', 2026, true);
        $this->createClimate($village, 'Kondisi Umum', '3', 'mdpl', null, true);

        $this->get('/infografis?tab=geografi')
            ->assertOk()
            ->assertSee('Lahan 2026')
            ->assertSee('Data penggunaan lahan tahun 2026')
            ->assertSee('Iklim 2026')
            ->assertSee('Kondisi Umum')
            ->assertDontSee('Lahan 2025')
            ->assertDontSee('Iklim 2025');
    }

    public function test_geography_sections_have_independent_empty_states(): void
    {
        $this->createVillage();

        $this->get('/infografis?tab=geografi')
            ->assertOk()
            ->assertSee('Data luas wilayah belum tersedia.')
            ->assertSee('Data penggunaan lahan belum tersedia.')
            ->assertSee('Koordinat desa belum tersedia.')
            ->assertSee('Data iklim belum tersedia.');
    }

    private function createVillage(array $attributes = []): Village
    {
        return Village::query()->create(array_merge([
            'name' => 'Desa Uji',
            'slug' => 'desa-uji',
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji No. 1',
        ], $attributes));
    }

    private function createLandUse(Village $village, int $year, string $label, bool $published): void
    {
        VillageLandUseArea::query()->create([
            'village_id' => $village->id,
            'fiscal_year' => $year,
            'label' => $label,
            'area_value' => 10,
            'unit' => 'Ha',
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }

    private function createClimate(Village $village, string $title, string $value, string $unit, ?int $year, bool $published, ?string $source = null, ?string $notes = null): void
    {
        VillageInfographicItem::query()->create([
            'village_id' => $village->id,
            'category' => 'geografi_iklim',
            'year' => $year,
            'title' => $title,
            'value' => $value,
            'unit' => $unit,
            'source' => $source,
            'notes' => $notes,
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }
}
