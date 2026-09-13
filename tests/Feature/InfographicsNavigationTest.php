<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillagePopulation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_and_legacy_tabs_normalize_to_kependudukan(): void
    {
        $this->createVillage();

        foreach (['', '?tab=kependudukan', '?tab=penduduk', '?tab=lainnya', '?tab=unknown'] as $query) {
            $this->get('/infografis'.$query)
                ->assertOk()
                ->assertSee('name="tab" value="kependudukan"', false)
                ->assertSee('>Kependudukan</a>', false);
        }
    }

    public function test_asset_and_planned_domain_tabs_are_available(): void
    {
        $this->createVillage();

        $this->get('/infografis?tab=aset')
            ->assertOk()
            ->assertSee('Peta Aset Desa');

        $this->get('/infografis?tab=geografi')
            ->assertOk()
            ->assertSee('Geografi & Iklim')
            ->assertSee('Ringkasan Wilayah');

        $this->get('/infografis?tab=infrastruktur')
            ->assertOk()
            ->assertSee('Infrastruktur')
            ->assertSee('Ringkasan Infrastruktur');

        $this->get('/infografis?tab=ekonomi')
            ->assertOk()
            ->assertSee('Ekonomi')
            ->assertSee('Ringkasan Ekonomi');

        $this->get('/infografis?tab=pemerintahan')
            ->assertOk()
            ->assertSee('Pemerintahan Desa')
            ->assertSee('Ringkasan Pemerintahan');

        $this->get('/infografis?tab=kesehatan')
            ->assertOk()
            ->assertSee('Kesehatan')
            ->assertSee('Ringkasan Kesehatan');

        $this->get('/infografis?tab=sdgs')
            ->assertOk()
            ->assertSee('SDGs Desa')
            ->assertSee('Skor SDGs Desa');
    }

    public function test_kependudukan_year_filter_remains_available(): void
    {
        $village = $this->createVillage();
        VillagePopulation::query()->create([
            'village_id' => $village->id,
            'year' => 2025,
            'male' => 101,
            'female' => 99,
            'households' => 50,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get('/infografis?tab=kependudukan&year=2025')
            ->assertOk()
            ->assertSee('101')
            ->assertSee('99')
            ->assertSee('2025');
    }

    private function createVillage(): Village
    {
        return Village::query()->create([
            'name' => 'Desa Uji',
            'slug' => 'desa-uji',
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji No. 1',
        ]);
    }
}
