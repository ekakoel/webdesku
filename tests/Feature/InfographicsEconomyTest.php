<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageInfographicItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsEconomyTest extends TestCase
{
    use RefreshDatabase;

    public function test_economy_uses_published_current_village_facilities_and_a_shared_latest_year(): void
    {
        $village = $this->createVillage();
        $otherVillage = $this->createVillage(['name' => 'Desa Lain', 'slug' => 'desa-lain']);
        $this->createAsset($village, 'UMKM Publik', 'umkm', true, 'Kuliner', 'Alamat UMKM');
        $this->createAsset($village, 'Pasar Publik', 'pasar', true, 'Pasar Desa');
        $this->createAsset($village, 'UMKM Draf', 'umkm', false);
        $this->createAsset($village, 'Fasilitas Tidak Terkait', 'fasilitas_umum', true);
        $this->createAsset($otherVillage, 'Pasar Desa Lain', 'pasar', true);
        $this->createAsset($village, 'Koperasi Asset Bukan Sumber', 'aset_desa', true);

        $this->createIndicator($village, 'ekonomi_jps', 2026, 'PKH Publik', '120', true, 'CATATAN_INTERNAL');
        $this->createIndicator($village, 'ekonomi_jps', 2025, 'JPS Tahun Lama', '99', true);
        $this->createIndicator($village, 'ekonomi_jps', 2026, 'JPS Draf', '99', false);
        $this->createIndicator($otherVillage, 'ekonomi_jps', 2026, 'JPS Desa Lain', '99', true);
        $this->createIndicator($village, 'ekonomi_koperasi', 2025, 'Koperasi Tahun Lama', '3', true);
        $this->createIndicator($village, 'ekonomi', 2026, 'Indikator Tidak Terkait', '99', true);

        $this->get('/infografis?tab=ekonomi')
            ->assertOk()
            ->assertSeeInOrder(['Ringkasan Ekonomi', 'UMKM', '>1</h3>', 'Pasar', '>1</h3>', 'Total Sarana Ekonomi', '>2</h3>'], false)
            ->assertSee('UMKM Publik')
            ->assertSee('Pasar Publik')
            ->assertSee('PKH Publik')
            ->assertSee('Data JPS tahun 2026')
            ->assertSee('Data koperasi belum tersedia untuk tahun 2026.')
            ->assertDontSee('UMKM Draf')
            ->assertDontSee('Fasilitas Tidak Terkait')
            ->assertDontSee('Pasar Desa Lain')
            ->assertDontSee('Koperasi Asset Bukan Sumber')
            ->assertDontSee('JPS Tahun Lama')
            ->assertDontSee('JPS Draf')
            ->assertDontSee('JPS Desa Lain')
            ->assertDontSee('Koperasi Tahun Lama')
            ->assertDontSee('Indikator Tidak Terkait')
            ->assertDontSee('CATATAN_INTERNAL');
    }

    public function test_economy_uses_the_selected_year_for_both_annual_sections(): void
    {
        $village = $this->createVillage();
        $this->createIndicator($village, 'ekonomi_jps', 2025, 'BPNT 2025', '20', true);
        $this->createIndicator($village, 'ekonomi_koperasi', 2025, 'Koperasi Simpan Pinjam', '2', true);
        $this->createIndicator($village, 'ekonomi_jps', 2026, 'PKH 2026', '30', true);
        $this->createIndicator($village, 'ekonomi_koperasi', 2026, 'Koperasi 2026', '4', false);

        $this->get('/infografis?tab=ekonomi&year=2025')
            ->assertOk()
            ->assertSee('BPNT 2025')
            ->assertSee('Koperasi Simpan Pinjam')
            ->assertSee('Data JPS tahun 2025')
            ->assertSee('Data koperasi tahun 2025')
            ->assertDontSee('PKH 2026')
            ->assertDontSee('Koperasi 2026');
    }

    public function test_economy_empty_states_are_independent(): void
    {
        $village = $this->createVillage();
        $this->createIndicator($village, 'ekonomi_jps', 2026, 'JPS Tersedia', '1', true);

        $this->get('/infografis?tab=ekonomi')
            ->assertOk()
            ->assertSee('Data sarana ekonomi belum tersedia.')
            ->assertSee('JPS Tersedia')
            ->assertSee('Data koperasi belum tersedia untuk tahun 2026.');
    }

    private function createVillage(array $attributes = []): Village
    {
        return Village::query()->create(array_merge([
            'name' => 'Desa Uji', 'slug' => 'desa-uji', 'district' => 'Kecamatan Uji', 'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji No. 1',
        ], $attributes));
    }

    private function createAsset(Village $village, string $name, string $type, bool $published, ?string $subcategory = null, ?string $address = null): void
    {
        VillageAsset::query()->create([
            'village_id' => $village->id, 'name' => $name, 'type' => $type, 'subcategory' => $subcategory, 'address' => $address,
            'is_published' => $published, 'published_at' => $published ? now() : null,
        ]);
    }

    private function createIndicator(Village $village, string $category, int $year, string $title, string $value, bool $published, ?string $notes = null): void
    {
        VillageInfographicItem::query()->create([
            'village_id' => $village->id, 'category' => $category, 'year' => $year, 'title' => $title, 'value' => $value,
            'unit' => $category === 'ekonomi_jps' ? 'KK' : 'unit', 'notes' => $notes,
            'is_published' => $published, 'published_at' => $published ? now() : null,
        ]);
    }
}
