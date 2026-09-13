<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Village;
use App\Models\VillageApbdesItem;
use App\Models\VillageOfficial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsGovernmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_government_uses_published_current_village_officials_apbdes_and_regulations(): void
    {
        $village = $this->createVillage();
        $otherVillage = $this->createVillage(['name' => 'Desa Lain', 'slug' => 'desa-lain']);
        VillageOfficial::query()->create(['village_id' => $village->id, 'name' => 'Made Publik', 'position' => 'Kepala Desa', 'bio' => 'CATATAN_INTERNAL', 'is_published' => true, 'published_at' => now()]);
        VillageOfficial::query()->create(['village_id' => $village->id, 'name' => 'Pejabat Draf', 'position' => 'Sekretaris', 'is_published' => false]);
        VillageOfficial::query()->create(['village_id' => $otherVillage->id, 'name' => 'Pejabat Desa Lain', 'position' => 'Kepala Desa', 'is_published' => true, 'published_at' => now()]);

        $this->createApbdesItem($village, 2026, 'pendapatan', 1000, true);
        $this->createApbdesItem($village, 2026, 'belanja', 800, true);
        $this->createApbdesItem($village, 2026, 'pembiayaan', 100, true);
        $this->createApbdesItem($village, 2025, 'pendapatan', 999, true);
        $this->createApbdesItem($village, 2026, 'belanja', 999, false);
        $this->createApbdesItem($otherVillage, 2026, 'pendapatan', 999, true);

        $this->createRegulation($village, 'Perdes Publik', true);
        $this->createRegulation($village, 'Perdes Draf', false);
        $this->createRegulation($otherVillage, 'Perdes Desa Lain', true);
        Announcement::query()->create(['village_id' => $village->id, 'type' => Announcement::TYPE_UMUM, 'title' => 'Pengumuman Bukan Produk Hukum', 'is_published' => true, 'published_at' => now()]);

        $this->get('/infografis?tab=pemerintahan')
            ->assertOk()
            ->assertSeeInOrder(['Ringkasan Pemerintahan', 'Jumlah Perangkat Desa', '>1</h3>', 'Jumlah Produk Hukum', '>1</h3>'], false)
            ->assertSee('Made Publik')
            ->assertSee('Kepala Desa')
            ->assertSee('APB Desa Tahun 2026')
            ->assertSee('Rp 1.000')
            ->assertSee('Rp 800')
            ->assertSee('Rp 100')
            ->assertSee('Perdes Publik')
            ->assertDontSee('Pejabat Draf')
            ->assertDontSee('Pejabat Desa Lain')
            ->assertDontSee('CATATAN_INTERNAL')
            ->assertDontSee('999')
            ->assertDontSee('Perdes Draf')
            ->assertDontSee('Perdes Desa Lain')
            ->assertDontSee('Pengumuman Bukan Produk Hukum');
    }

    public function test_selected_apbdes_year_does_not_fall_back_to_another_year(): void
    {
        $village = $this->createVillage();
        $this->createApbdesItem($village, 2026, 'pendapatan', 1000, true);

        $this->get('/infografis?tab=pemerintahan&year=2027')
            ->assertOk()
            ->assertSee('Data APB Desa belum tersedia untuk tahun 2027.')
            ->assertDontSee('Rp 1.000');
    }

    public function test_government_empty_states_are_independent(): void
    {
        $village = $this->createVillage();
        VillageOfficial::query()->create(['village_id' => $village->id, 'name' => 'Komang Publik', 'position' => 'Sekretaris Desa', 'is_published' => true, 'published_at' => now()]);

        $this->get('/infografis?tab=pemerintahan')
            ->assertOk()
            ->assertSee('Komang Publik')
            ->assertSee('Data APB Desa belum tersedia.')
            ->assertSee('Data produk hukum belum tersedia.');
    }

    private function createVillage(array $attributes = []): Village
    {
        return Village::query()->create(array_merge([
            'name' => 'Desa Uji', 'slug' => 'desa-uji', 'district' => 'Kecamatan Uji', 'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji No. 1',
        ], $attributes));
    }

    private function createApbdesItem(Village $village, int $year, string $type, int $amount, bool $published): void
    {
        VillageApbdesItem::query()->create([
            'village_id' => $village->id, 'fiscal_year' => $year, 'type' => $type, 'category' => ucfirst($type), 'amount' => $amount,
            'is_published' => $published, 'published_at' => $published ? now() : null,
        ]);
    }

    private function createRegulation(Village $village, string $title, bool $published): void
    {
        Announcement::query()->create([
            'village_id' => $village->id, 'type' => Announcement::TYPE_PERATURAN, 'title' => $title,
            'is_published' => $published, 'published_at' => $published ? now() : null,
        ]);
    }
}
