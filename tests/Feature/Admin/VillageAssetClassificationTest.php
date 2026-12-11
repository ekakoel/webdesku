<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageAssetClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_create_an_explicit_worship_facility_asset(): void
    {
        Village::query()->create([
            'name' => 'Desa Uji', 'slug' => 'desa-uji', 'district' => 'Kecamatan Uji', 'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji',
        ]);
        $user = User::factory()->create(['role' => 'operator']);

        $this->actingAs($user)->post(route('admin.village-assets.store'), [
            'name' => 'Pura Uji', 'type' => 'tempat_ibadah', 'subcategory' => 'Pura', 'latitude' => -8.65, 'longitude' => 115.21, 'is_published' => true,
        ])->assertRedirect(route('admin.village-assets.index'));

        $this->assertDatabaseHas('village_assets', ['name' => 'Pura Uji', 'type' => 'tempat_ibadah', 'is_published' => true]);
    }

    public function test_asset_type_must_use_a_controlled_option(): void
    {
        Village::query()->create([
            'name' => 'Desa Uji', 'slug' => 'desa-uji', 'district' => 'Kecamatan Uji', 'city' => 'Kabupaten Uji', 'province' => 'Bali', 'address' => 'Jl. Uji',
        ]);
        $user = User::factory()->create(['role' => 'operator']);

        $this->actingAs($user)->from(route('admin.village-assets.create'))->post(route('admin.village-assets.store'), [
            'name' => 'Aset Tidak Terkontrol', 'type' => 'tidak_valid', 'latitude' => -8.65, 'longitude' => 115.21,
        ])->assertSessionHasErrors('type');
    }
}
