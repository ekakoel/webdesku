<?php

namespace Tests\Feature\Admin;

use App\Models\ModuleSetting;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageHamlet;
use App\Support\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ModuleManager::clearCache();
    }

    protected function tearDown(): void
    {
        ModuleManager::clearCache();

        parent::tearDown();
    }

    public function test_aparat_sees_domain_grouped_desktop_and_mobile_navigation(): void
    {
        $response = $this->actingAs($this->aparat())->get(route('admin.village-hamlets.index'));

        $response->assertOk()
            ->assertSeeInOrder([
                'Konten Website',
                'Layanan Desa',
                'Data Desa',
                'Profil Desa',
                'Tata Kelola',
                'Tautan Terkait',
            ])
            ->assertSee('Tambah Tautan')
            ->assertSee(route('admin.related-links.index'), false)
            ->assertSee('Kependudukan')
            ->assertSee('Banjar / Dusun')
            ->assertSee('Geografi &amp; Wilayah', false)
            ->assertSee('Peta Desa')
            ->assertSee('category=geografi_iklim', false)
            ->assertSee('Aset &amp; Infrastruktur Desa', false)
            ->assertSee('category=ekonomi_jps', false)
            ->assertSee('category=ekonomi_koperasi', false)
            ->assertSee('category=kesehatan_penyakit', false)
            ->assertSee('Pemerintahan &amp; Keuangan', false)
            ->assertSee('APBDes')
            ->assertSee('Data Kesejahteraan (Desil)')
            ->assertSee('Skor SDGs Desa')
            ->assertSee('Informasi Transparansi')
            ->assertSee('Indikator Data Desa')
            ->assertSee('sm:hidden', false)
            ->assertDontSee('Infografis &amp; Transparansi', false)
            ->assertDontSee('Statistik &amp; Data', false)
            ->assertDontSee('Kelola Infografis Lainnya')
            ->assertSee('w-96', false);
    }

    public function test_super_admin_sees_operator_navigation_and_super_admin_control(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('admin.village-hamlets.index'))
            ->assertOk()
            ->assertSee('Data Desa')
            ->assertSee('Super Admin');
    }

    public function test_public_user_does_not_see_admin_navigation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'public']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Konten Website')
            ->assertDontSee('Data Desa')
            ->assertDontSee('Tata Kelola')
            ->assertDontSee('Tambah Tautan');
    }

    public function test_disabled_modules_hide_their_navigation_items(): void
    {
        ModuleSetting::query()->create(['module_key' => 'infographics', 'is_enabled' => false]);
        ModuleSetting::query()->create(['module_key' => 'desil', 'is_enabled' => false]);
        ModuleSetting::query()->create(['module_key' => 'transparency', 'is_enabled' => false]);
        ModuleManager::clearCache();

        $this->actingAs($this->aparat())
            ->get(route('admin.village-hamlets.index'))
            ->assertOk()
            ->assertSee('Banjar / Dusun')
            ->assertSee('Peta Desa')
            ->assertDontSee('Data Penduduk')
            ->assertDontSee('Aset &amp; Infrastruktur Desa', false)
            ->assertDontSee('Jaring Pengaman Sosial')
            ->assertDontSee('Data Penyakit')
            ->assertDontSee('Data Kesejahteraan (Desil)')
            ->assertDontSee('Skor SDGs Desa')
            ->assertDontSee('Informasi Transparansi');
    }

    public function test_data_desa_parent_is_active_for_create_and_edit_child_routes(): void
    {
        $village = Village::query()->create([
            'name' => 'Desa Uji',
            'slug' => 'desa-uji',
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji',
        ]);
        $hamlet = VillageHamlet::query()->create([
            'village_id' => $village->id,
            'name' => 'Banjar Uji',
            'normalized_name' => 'BANJAR UJI',
            'is_active' => true,
        ]);

        $this->actingAs($this->aparat())
            ->get(route('admin.village-hamlets.create'))
            ->assertOk()
            ->assertSee('text-indigo-700', false);

        $this->actingAs($this->aparat())
            ->get(route('admin.village-hamlets.edit', $hamlet))
            ->assertOk()
            ->assertSee('text-indigo-700', false);
    }

    private function aparat(): User
    {
        return User::factory()->create(['role' => 'aparat']);
    }
}
