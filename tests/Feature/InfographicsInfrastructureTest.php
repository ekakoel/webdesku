<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_infrastructure_uses_published_current_village_assets_with_explicit_classifications(): void
    {
        $village = $this->createVillage();
        $otherVillage = $this->createVillage(['name' => 'Desa Lain', 'slug' => 'desa-lain']);

        $this->createAsset($village, 'Sekolah Publik', 'pendidikan', true, 'SD', 'Alamat Sekolah');
        $this->createAsset($village, 'PAUD Publik', 'pendidikan', true, 'PAUD');
        $this->createAsset($village, 'Sekolah Draf', 'pendidikan', false);
        $this->createAsset($village, 'Puskesmas Publik', 'kesehatan', true, 'Puskesmas', 'Alamat Puskesmas');
        $this->createAsset($village, 'Pura Publik', 'tempat_ibadah', true, 'Pura', 'Alamat Pura', 'CATATAN_INTERNAL');
        $this->createAsset($village, 'Pasar Tidak Terkait', 'pasar', true);
        $this->createAsset($otherVillage, 'Sekolah Desa Lain', 'pendidikan', true);
        $this->createAsset($otherVillage, 'Ibadah Desa Lain', 'tempat_ibadah', true);

        $this->get('/infografis?tab=infrastruktur')
            ->assertOk()
            ->assertSeeInOrder(['Ringkasan Infrastruktur', 'Sarana Pendidikan', '>2</h3>', 'Sarana Kesehatan', '>1</h3>', 'Tempat Ibadah', '>1</h3>'], false)
            ->assertSee('Sekolah Publik')
            ->assertSee('PAUD Publik')
            ->assertSee('Puskesmas Publik')
            ->assertSee('Pura Publik')
            ->assertSee('SD')
            ->assertSee('Alamat Puskesmas')
            ->assertDontSee('Sekolah Draf')
            ->assertDontSee('Pasar Tidak Terkait')
            ->assertDontSee('Sekolah Desa Lain')
            ->assertDontSee('Ibadah Desa Lain')
            ->assertDontSee('CATATAN_INTERNAL');
    }

    public function test_infrastructure_category_empty_states_are_independent(): void
    {
        $village = $this->createVillage();
        $this->createAsset($village, 'Klinik Publik', 'kesehatan', true, 'Klinik');

        $this->get('/infografis?tab=infrastruktur')
            ->assertOk()
            ->assertSee('Data sarana pendidikan belum tersedia.')
            ->assertSee('Klinik Publik')
            ->assertSee('Data tempat ibadah belum tersedia.');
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

    private function createAsset(Village $village, string $name, string $type, bool $published, ?string $subcategory = null, ?string $address = null, ?string $description = null): void
    {
        VillageAsset::query()->create([
            'village_id' => $village->id,
            'name' => $name,
            'type' => $type,
            'subcategory' => $subcategory,
            'address' => $address,
            'description' => $description,
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }
}
