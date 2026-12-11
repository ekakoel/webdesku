<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageHamlet;
use App\Models\VillagePopulationDemographic;
use App\Models\VillagePopulationStat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillagePopulationDemographicCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_create_update_and_delete_published_hamlet_demographic(): void
    {
        [$village, $user] = $this->villageAndAparat();
        $hamlet = VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Uji', 'normalized_name' => 'BANJAR UJI', 'is_active' => true]);

        $this->actingAs($user)->post(route('admin.village-population-demographics.store'), [
            'year' => 2026, 'dimension' => VillagePopulationDemographic::DIMENSION_HAMLET, 'village_hamlet_id' => $hamlet->id,
            'gender' => VillagePopulationDemographic::GENDER_LAKI_LAKI, 'value' => 125, 'source' => 'Profil Desa 2026',
            'notes' => 'Agregat terverifikasi', 'sort_order' => 2, 'is_published' => true,
        ])->assertRedirect(route('admin.village-population-demographics.index'));

        $item = VillagePopulationDemographic::query()->firstOrFail();
        $this->assertSame($village->id, $item->village_id);
        $this->assertSame($hamlet->id, $item->village_hamlet_id);
        $this->assertSame('hamlet:'.$hamlet->id, $item->segment_key);
        $this->assertNull($item->segment_label);
        $this->assertTrue($item->is_published);
        $this->assertNotNull($item->published_at);
        $this->assertTrue($item->hamlet->is($hamlet));
        $this->assertTrue($village->populationDemographics()->whereKey($item->id)->exists());

        $this->actingAs($user)->put(route('admin.village-population-demographics.update', $item), [
            'year' => 2026, 'dimension' => VillagePopulationDemographic::DIMENSION_HAMLET, 'village_hamlet_id' => $hamlet->id,
            'gender' => VillagePopulationDemographic::GENDER_LAKI_LAKI, 'value' => 130, 'sort_order' => 3, 'is_published' => false,
        ])->assertRedirect(route('admin.village-population-demographics.index'));

        $this->assertDatabaseHas('village_population_demographics', ['id' => $item->id, 'value' => 130, 'is_published' => false, 'published_at' => null]);
        $this->actingAs($user)->delete(route('admin.village-population-demographics.destroy', $item))->assertRedirect(route('admin.village-population-demographics.index'));
        $this->assertDatabaseMissing('village_population_demographics', ['id' => $item->id]);
    }

    public function test_demographic_validation_rejects_invalid_dimension_gender_value_and_hamlet_scope(): void
    {
        [, $user] = $this->villageAndAparat();
        $otherVillage = Village::query()->create($this->villageAttributes('desa-lain', 'Desa Lain'));
        $otherHamlet = VillageHamlet::query()->create(['village_id' => $otherVillage->id, 'name' => 'Banjar Lain', 'normalized_name' => 'BANJAR LAIN', 'is_active' => true]);

        $this->actingAs($user)->from(route('admin.village-population-demographics.create'))->post(route('admin.village-population-demographics.store'), [
            'year' => 2026, 'dimension' => 'tidak_valid', 'gender' => 'all', 'value' => -1,
        ])->assertSessionHasErrors(['dimension', 'gender', 'value']);

        $this->actingAs($user)->from(route('admin.village-population-demographics.create'))->post(route('admin.village-population-demographics.store'), [
            'year' => 2026, 'dimension' => VillagePopulationDemographic::DIMENSION_HAMLET, 'gender' => VillagePopulationDemographic::GENDER_PEREMPUAN, 'value' => 1,
        ])->assertSessionHasErrors('village_hamlet_id');

        $this->actingAs($user)->from(route('admin.village-population-demographics.create'))->post(route('admin.village-population-demographics.store'), [
            'year' => 2026, 'dimension' => VillagePopulationDemographic::DIMENSION_HAMLET, 'village_hamlet_id' => $otherHamlet->id,
            'gender' => VillagePopulationDemographic::GENDER_PEREMPUAN, 'value' => 1,
        ])->assertSessionHasErrors('village_hamlet_id');

        $this->assertDatabaseCount('village_population_demographics', 0);
    }

    public function test_citizenship_and_ethnicity_require_segment_label_and_reject_duplicates(): void
    {
        [, $user] = $this->villageAndAparat();
        $missingSegment = ['year' => 2026, 'dimension' => VillagePopulationDemographic::DIMENSION_CITIZENSHIP, 'gender' => VillagePopulationDemographic::GENDER_LAKI_LAKI, 'value' => 10];
        $this->actingAs($user)->from(route('admin.village-population-demographics.create'))->post(route('admin.village-population-demographics.store'), $missingSegment)->assertSessionHasErrors('segment_label');

        $citizenship = [...$missingSegment, 'segment_label' => 'Warga Negara Indonesia', 'is_published' => true];
        $this->actingAs($user)->post(route('admin.village-population-demographics.store'), $citizenship)->assertRedirect(route('admin.village-population-demographics.index'));
        $this->actingAs($user)->from(route('admin.village-population-demographics.create'))->post(route('admin.village-population-demographics.store'), $citizenship)->assertSessionHasErrors('segment_key');

        $ethnicity = [...$citizenship, 'dimension' => VillagePopulationDemographic::DIMENSION_ETHNICITY, 'segment_label' => 'Bali'];
        $this->actingAs($user)->post(route('admin.village-population-demographics.store'), $ethnicity)->assertRedirect(route('admin.village-population-demographics.index'));
        $this->assertDatabaseHas('village_population_demographics', ['dimension' => 'ethnicity', 'segment_key' => 'bali', 'gender' => 'laki_laki']);
    }

    public function test_duplicate_hamlet_gender_year_is_rejected_and_household_head_gender_category_is_accepted(): void
    {
        [$village, $user] = $this->villageAndAparat();
        $hamlet = VillageHamlet::query()->create(['village_id' => $village->id, 'name' => 'Banjar Uji', 'normalized_name' => 'BANJAR UJI', 'is_active' => true]);
        $payload = ['year' => 2026, 'dimension' => VillagePopulationDemographic::DIMENSION_HAMLET, 'village_hamlet_id' => $hamlet->id, 'gender' => VillagePopulationDemographic::GENDER_PEREMPUAN, 'value' => 100];
        $this->actingAs($user)->post(route('admin.village-population-demographics.store'), $payload)->assertRedirect(route('admin.village-population-demographics.index'));
        $this->actingAs($user)->from(route('admin.village-population-demographics.create'))->post(route('admin.village-population-demographics.store'), $payload)->assertSessionHasErrors('segment_key');

        $this->actingAs($user)->post(route('admin.village-population-stats.store'), [
            'year' => 2026, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER, 'label' => 'Laki-laki',
            'value' => 50, 'unit' => 'KK', 'is_published' => true,
        ])->assertRedirect(route('admin.village-population-stats.index'));
        $this->assertDatabaseHas('village_population_stats', ['village_id' => $village->id, 'category' => VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER]);
    }

    private function villageAndAparat(): array
    {
        return [Village::query()->create($this->villageAttributes('desa-uji', 'Desa Uji')), User::factory()->create(['role' => 'operator'])];
    }

    private function villageAttributes(string $slug, string $name): array
    {
        return ['name' => $name, 'slug' => $slug, 'district' => 'Kecamatan Uji', 'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji'];
    }
}
