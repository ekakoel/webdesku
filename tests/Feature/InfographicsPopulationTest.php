<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageHamlet;
use App\Models\VillagePopulation;
use App\Models\VillagePopulationDemographic;
use App\Models\VillagePopulationStat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfographicsPopulationTest extends TestCase
{
    use RefreshDatabase;

    public function test_kependudukan_uses_published_same_year_summary_and_categories(): void
    {
        $village = $this->createVillage();
        $otherVillage = Village::query()->create([
            'name' => 'Desa Lain', 'slug' => 'desa-lain', 'district' => 'Kecamatan Lain', 'city' => 'Kabupaten Lain', 'province' => 'Bali', 'address' => 'Jl. Lain',
        ]);

        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2025, 'male' => 120, 'female' => 100, 'households' => 70, 'is_published' => true, 'published_at' => now()]);
        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2024, 'male' => 999, 'female' => 999, 'households' => 999, 'is_published' => false]);

        foreach ([
            VillagePopulationStat::CATEGORY_AGAMA => 'Hindu',
            VillagePopulationStat::CATEGORY_PENDIDIKAN => 'SMA',
            VillagePopulationStat::CATEGORY_PEKERJAAN => 'Petani',
            VillagePopulationStat::CATEGORY_UMUR => '18-56 Tahun',
        ] as $category => $label) {
            VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2025, 'category' => $category, 'label' => $label, 'value' => 10, 'is_published' => true, 'published_at' => now()]);
        }
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2024, 'category' => VillagePopulationStat::CATEGORY_AGAMA, 'label' => 'Rahasia', 'value' => 1, 'is_published' => false]);
        VillagePopulationStat::query()->create(['village_id' => $otherVillage->id, 'year' => 2025, 'category' => VillagePopulationStat::CATEGORY_AGAMA, 'label' => 'Desa Lain', 'value' => 1, 'is_published' => true, 'published_at' => now()]);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2023, 'category' => VillagePopulationStat::CATEGORY_AGAMA, 'label' => 'Tahun Statistik Saja', 'value' => 1, 'is_published' => true, 'published_at' => now()]);

        $this->get('/infografis?tab=kependudukan&year=2025')
            ->assertOk()
            ->assertSee('220')
            ->assertSee('120')
            ->assertSee('100')
            ->assertSee('70')
            ->assertSee('120,0')
            ->assertSeeInOrder(['Hindu', 'SMA', 'Petani', '18-56 Tahun'])
            ->assertSee('value="2023"', false)
            ->assertDontSee('999')
            ->assertDontSee('Rahasia')
            ->assertDontSee('Desa Lain');
    }

    public function test_gender_ratio_is_unavailable_when_female_population_is_zero(): void
    {
        $village = $this->createVillage();
        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2026, 'male' => 10, 'female' => 0, 'households' => 4, 'is_published' => true, 'published_at' => now()]);

        $this->get('/infografis?tab=kependudukan&year=2026')
            ->assertOk()
            ->assertSee('Tidak tersedia')
            ->assertDontSee('Infinity')
            ->assertDontSee('NaN');
    }

    public function test_published_multidimensional_population_sections_use_the_selected_snapshot_year(): void
    {
        $village = $this->createVillage();
        $otherVillage = Village::query()->create(['name' => 'Desa Lain', 'slug' => 'desa-lain', 'district' => 'Kecamatan Lain', 'city' => 'Kabupaten Lain', 'province' => 'Bali', 'address' => 'Jl. Lain']);
        $hamlet = VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Uji', 'normalized_name' => 'BANJAR UJI', 'is_active' => true]);
        $otherHamlet = VillageHamlet::query()->create(['village_id' => $otherVillage->id, 'name' => 'Banjar Lain', 'normalized_name' => 'BANJAR LAIN', 'is_active' => true]);
        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2026, 'male' => 100, 'female' => 80, 'households' => 50, 'is_published' => true, 'published_at' => now()]);
        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2025, 'male' => 9, 'female' => 9, 'households' => 9, 'is_published' => true, 'published_at' => now()]);

        $this->createDemographic($village, 2026, 'hamlet', 'hamlet:'.$hamlet->id, null, 'laki_laki', 100, $hamlet->id);
        $this->createDemographic($village, 2026, 'hamlet', 'hamlet:'.$hamlet->id, null, 'perempuan', 80, $hamlet->id);
        $this->createDemographic($otherVillage, 2026, 'hamlet', 'hamlet:'.$otherHamlet->id, null, 'laki_laki', 999, $otherHamlet->id);
        $this->createDemographic($village, 2026, 'citizenship', 'warga-negara-indonesia', 'Warga Negara Indonesia', 'laki_laki', 100, null, true, 'RAHASIA-REF');
        $this->createDemographic($village, 2026, 'citizenship', 'warga-negara-indonesia', 'Warga Negara Indonesia', 'perempuan', 80);
        $this->createDemographic($village, 2026, 'ethnicity', 'bali', 'Bali', 'laki_laki', 100);
        $this->createDemographic($village, 2026, 'ethnicity', 'bali', 'Bali', 'perempuan', 80);
        $this->createDemographic($village, 2025, 'ethnicity', 'lama', 'Etnis Lama', 'laki_laki', 9);
        $this->createDemographic($village, 2026, 'citizenship', 'tidak-publik', 'Tidak Publik', 'laki_laki', 1, null, false);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER, 'label' => 'Laki-laki', 'value' => 30, 'is_published' => true, 'published_at' => now()]);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER, 'label' => 'Perempuan', 'value' => 20, 'is_published' => true, 'published_at' => now()]);

        $this->get('/infografis?tab=kependudukan&year=2026')
            ->assertOk()
            ->assertSeeInOrder(['Penduduk Menurut Dusun/Banjar dan Jenis Kelamin', 'Penduduk Menurut Agama/Kepercayaan', 'Penduduk Menurut Kewarganegaraan dan Jenis Kelamin', 'Kepala Keluarga Menurut Jenis Kelamin', 'Penduduk Menurut Suku/Etnis'])
            ->assertSee('Banjar Uji')
            ->assertSee('Warga Negara Indonesia')
            ->assertSee('Bali')
            ->assertSee('30')
            ->assertSee('20')
            ->assertDontSee('Banjar Lain')
            ->assertDontSee('Tidak Publik')
            ->assertDontSee('Etnis Lama')
            ->assertDontSee('hamlet:'.$hamlet->id)
            ->assertDontSee('RAHASIA-REF')
            ->assertDontSee('Perlu Verifikasi');
    }

    public function test_multidimensional_mismatches_show_neutral_warnings_and_empty_sections_stay_independent(): void
    {
        $village = $this->createVillage();
        $hamlet = VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Uji', 'normalized_name' => 'BANJAR UJI', 'is_active' => true]);
        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2026, 'male' => 100, 'female' => 80, 'households' => 50, 'is_published' => true, 'published_at' => now()]);
        $this->createDemographic($village, 2026, 'hamlet', 'hamlet:'.$hamlet->id, null, 'laki_laki', 99, $hamlet->id);
        $this->createDemographic($village, 2026, 'citizenship', 'wni', 'WNI', 'perempuan', 79);
        $this->createDemographic($village, 2026, 'ethnicity', 'bali', 'Bali', 'laki_laki', 100);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER, 'label' => 'Laki-laki', 'value' => 49, 'is_published' => true, 'published_at' => now()]);

        $this->get('/infografis?tab=kependudukan&year=2026')
            ->assertOk()
            ->assertSee('Perlu Verifikasi')
            ->assertSee('Jumlah penduduk menurut Dusun/Banjar belum sama dengan ringkasan penduduk.')
            ->assertSee('Jumlah penduduk menurut kewarganegaraan belum sama dengan ringkasan penduduk.')
            ->assertSee('Jumlah penduduk menurut suku/etnis belum sama dengan total penduduk.')
            ->assertSee('Total kepala keluarga berdasarkan jenis kelamin berbeda dari jumlah KK pada ringkasan penduduk.')
            ->assertSee('Data agama/kepercayaan belum tersedia untuk tahun 2026.')
            ->assertSee('Data pendidikan belum tersedia untuk tahun 2026.')
            ->assertSee('Data pekerjaan belum tersedia untuk tahun 2026.')
            ->assertSee('Data kelompok umur belum tersedia untuk tahun 2026.');
    }

    public function test_selected_snapshot_never_falls_back_to_another_year_when_no_population_exists(): void
    {
        $village = $this->createVillage();
        $hamlet = VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Lama', 'normalized_name' => 'BANJAR LAMA', 'is_active' => true]);
        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2025, 'male' => 100, 'female' => 100, 'households' => 50, 'is_published' => true, 'published_at' => now()]);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2025, 'category' => VillagePopulationStat::CATEGORY_AGAMA, 'label' => 'Agama Lama', 'value' => 200, 'is_published' => true, 'published_at' => now()]);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2025, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER, 'label' => 'Laki-laki', 'value' => 50, 'is_published' => true, 'published_at' => now()]);
        $this->createDemographic($village, 2025, 'hamlet', 'hamlet:'.$hamlet->id, null, 'laki_laki', 100, $hamlet->id);
        $this->createDemographic($village, 2025, 'citizenship', 'lama', 'Kewarganegaraan Lama', 'laki_laki', 100);
        $this->createDemographic($village, 2025, 'ethnicity', 'lama', 'Etnis Lama', 'laki_laki', 100);

        $this->get('/infografis?tab=kependudukan&year=2026')
            ->assertOk()
            ->assertSee('Data penduduk belum tersedia untuk tahun yang dipilih.')
            ->assertSee('Data penduduk menurut Dusun/Banjar belum tersedia untuk tahun 2026.')
            ->assertSee('Data agama/kepercayaan belum tersedia untuk tahun 2026.')
            ->assertSee('Data kepala keluarga menurut jenis kelamin belum tersedia untuk tahun 2026.')
            ->assertDontSee('Banjar Lama')
            ->assertDontSee('Agama Lama')
            ->assertDontSee('Kewarganegaraan Lama')
            ->assertDontSee('Etnis Lama');
    }

    public function test_all_published_population_subsections_are_isolated_by_village_category_and_dimension(): void
    {
        $village = $this->createVillage();
        $otherVillage = Village::query()->create(['name' => 'Desa Lain', 'slug' => 'desa-lain', 'district' => 'Kecamatan Lain', 'city' => 'Kabupaten Lain', 'province' => 'Bali', 'address' => 'Jl. Lain']);
        $hamlet = VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Publik', 'normalized_name' => 'BANJAR PUBLIK', 'is_active' => true]);
        VillagePopulation::query()->create(['village_id' => $village->id, 'year' => 2026, 'male' => 111, 'female' => 122, 'households' => 100, 'is_published' => true, 'published_at' => now()]);
        VillagePopulation::query()->create(['village_id' => $otherVillage->id, 'year' => 2026, 'male' => 999, 'female' => 999, 'households' => 999, 'is_published' => true, 'published_at' => now()]);

        foreach ([VillagePopulationStat::CATEGORY_AGAMA => 'Agama Publik', VillagePopulationStat::CATEGORY_PENDIDIKAN => 'Pendidikan Publik', VillagePopulationStat::CATEGORY_PEKERJAAN => 'Pekerjaan Publik', VillagePopulationStat::CATEGORY_UMUR => 'Umur Publik'] as $category => $label) {
            VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => $category, 'label' => $label, 'value' => 1, 'is_published' => true, 'published_at' => now()]);
        }
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_STATUS_KAWIN, 'label' => 'Status Kawin Tersembunyi', 'value' => 1, 'is_published' => true, 'published_at' => now()]);
        VillagePopulationStat::query()->create(['village_id' => $otherVillage->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_AGAMA, 'label' => 'Agama Desa Lain', 'value' => 1, 'is_published' => true, 'published_at' => now()]);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_PENDIDIKAN, 'label' => 'Pendidikan Draf', 'value' => 1, 'is_published' => false]);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER, 'label' => 'Laki-laki', 'value' => 51, 'is_published' => true, 'published_at' => now()]);
        VillagePopulationStat::query()->create(['village_id' => $village->id, 'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER, 'label' => 'Perempuan', 'value' => 49, 'is_published' => true, 'published_at' => now()]);

        $this->createDemographic($village, 2026, 'hamlet', 'hamlet:'.$hamlet->id, null, 'laki_laki', 111, $hamlet->id);
        $this->createDemographic($village, 2026, 'hamlet', 'hamlet:'.$hamlet->id, null, 'perempuan', 122, $hamlet->id);
        $this->createDemographic($village, 2026, 'citizenship', 'wni', 'WNI Publik', 'laki_laki', 111);
        $this->createDemographic($village, 2026, 'citizenship', 'wni', 'WNI Publik', 'perempuan', 122);
        $this->createDemographic($village, 2026, 'ethnicity', 'bali', 'Etnis Publik', 'laki_laki', 111);
        $this->createDemographic($village, 2026, 'ethnicity', 'bali', 'Etnis Publik', 'perempuan', 122);
        $this->createDemographic($village, 2026, 'other', 'other', 'Dimensi Tersembunyi', 'laki_laki', 1);
        $this->createDemographic($otherVillage, 2026, 'citizenship', 'lain', 'WNI Desa Lain', 'laki_laki', 999);
        $this->createDemographic($village, 2026, 'ethnicity', 'draf', 'Etnis Draf', 'laki_laki', 1, null, false);

        $this->get('/infografis?tab=kependudukan&year=2026')
            ->assertOk()
            ->assertSeeInOrder(['Agama Publik', 'WNI Publik', 'Pendidikan Publik', 'Pekerjaan Publik', 'Umur Publik', 'Etnis Publik'])
            ->assertSeeInOrder(['WNI Publik', '111', '122', '233'])
            ->assertSeeInOrder(['Kepala Keluarga Menurut Jenis Kelamin', '51', '49', '100'])
            ->assertDontSee('999')
            ->assertDontSee('Status Kawin Tersembunyi')
            ->assertDontSee('Agama Desa Lain')
            ->assertDontSee('Pendidikan Draf')
            ->assertDontSee('Dimensi Tersembunyi')
            ->assertDontSee('WNI Desa Lain')
            ->assertDontSee('Etnis Draf')
            ->assertDontSee('Perlu Verifikasi');
    }

    private function createDemographic(Village $village, int $year, string $dimension, string $segmentKey, ?string $segmentLabel, string $gender, int $value, ?int $hamletId = null, bool $published = true, ?string $notes = null): void
    {
        VillagePopulationDemographic::query()->create([
            'village_id' => $village->id,
            'year' => $year,
            'dimension' => $dimension,
            'segment_key' => $segmentKey,
            'segment_label' => $segmentLabel,
            'village_hamlet_id' => $hamletId,
            'gender' => $gender,
            'value' => $value,
            'notes' => $notes,
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }

    private function createVillage(): Village
    {
        return Village::query()->create([
            'name' => 'Desa Uji', 'slug' => 'desa-uji', 'district' => 'Kecamatan Uji', 'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji No. 1',
        ]);
    }
}
