<?php

namespace Tests\Feature;

use App\Models\SdgsIndicator;
use App\Models\SdgsIndicatorSourceMapping;
use App\Models\SdgsStandard;
use App\Models\SdgsStandardGoal;
use App\Models\Village;
use App\Models\VillageSdgsIndicatorValue;
use App\Support\SdgsSourceKeys;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SdgsIndicatorSourceMappingTest extends TestCase
{
    use RefreshDatabase;

    public function test_mapping_belongs_to_indicator_accepts_a_registered_source_and_defaults_to_unmapped(): void
    {
        $indicator = $this->indicator();
        $mapping = SdgsIndicatorSourceMapping::query()->create([
            'sdgs_indicator_id' => $indicator->id,
            'source_key' => SdgsSourceKeys::POPULATION_SUMMARY,
        ]);
        $mapping->refresh();

        $this->assertTrue($indicator->sourceMappings()->whereKey($mapping)->exists());
        $this->assertSame(SdgsIndicatorSourceMapping::STATUS_UNMAPPED, $mapping->mapping_status);
        $this->assertSame(SdgsSourceKeys::POPULATION_SUMMARY, $mapping->source_key);
    }

    public function test_all_controlled_mapping_statuses_are_accepted(): void
    {
        $indicator = $this->indicator();
        $sourceKeys = SdgsSourceKeys::keys();

        foreach (SdgsIndicatorSourceMapping::STATUSES as $index => $status) {
            $mapping = SdgsIndicatorSourceMapping::query()->create([
                'sdgs_indicator_id' => $indicator->id,
                'source_key' => $sourceKeys[$index],
                'mapping_status' => $status,
            ]);

            $this->assertSame($status, $mapping->mapping_status);
        }
    }

    public function test_mapping_rejects_unregistered_source_keys_and_statuses(): void
    {
        $indicator = $this->indicator();

        try {
            SdgsIndicatorSourceMapping::query()->create([
                'sdgs_indicator_id' => $indicator->id,
                'source_key' => 'unregistered.source',
            ]);
            $this->fail('Unregistered source key was accepted.');
        } catch (LogicException) {
            $this->assertDatabaseCount('sdgs_indicator_source_mappings', 0);
        }

        $this->expectException(LogicException::class);

        SdgsIndicatorSourceMapping::query()->create([
            'sdgs_indicator_id' => $indicator->id,
            'source_key' => SdgsSourceKeys::POPULATION_SUMMARY,
            'mapping_status' => 'unknown',
        ]);
    }

    public function test_annual_indicator_value_stores_zero_and_safe_lineage_without_score_side_effects(): void
    {
        $village = $this->village('desa-uji');
        $indicator = $this->indicator();
        $lineage = [
            'source_key' => SdgsSourceKeys::POPULATION_SUMMARY,
            'source_year' => 2026,
            'aggregate_scope' => 'village',
        ];

        $value = VillageSdgsIndicatorValue::query()->create([
            'village_id' => $village->id,
            'sdgs_indicator_id' => $indicator->id,
            'year' => 2026,
            'value' => 0,
            'source_key' => SdgsSourceKeys::POPULATION_SUMMARY,
            'calculation_status' => VillageSdgsIndicatorValue::STATUS_AVAILABLE,
            'source_lineage_snapshot' => $lineage,
        ]);
        $value->refresh();

        $this->assertSame('0.000000', $value->value);
        $this->assertNull($value->numerator);
        $this->assertNull($value->denominator);
        $this->assertSame($lineage, $value->source_lineage_snapshot);
        $this->assertTrue($village->sdgsIndicatorValues()->whereKey($value)->exists());
        $this->assertTrue($indicator->villageValues()->whereKey($value)->exists());
        $this->assertDatabaseCount('village_sdgs_scores', 0);
        $this->assertDatabaseCount('village_sdgs_goal_scores', 0);
    }

    public function test_missing_source_is_null_not_zero_and_annual_values_are_unique_per_village_indicator_and_year(): void
    {
        $village = $this->village('desa-uji');
        $indicator = $this->indicator();
        $missingValue = VillageSdgsIndicatorValue::query()->create([
            'village_id' => $village->id,
            'sdgs_indicator_id' => $indicator->id,
            'year' => 2026,
            'source_key' => SdgsSourceKeys::HEALTH_DISEASE,
            'calculation_status' => VillageSdgsIndicatorValue::STATUS_MISSING_SOURCE,
        ]);

        $this->assertNull($missingValue->value);
        $this->assertNotSame(0, $missingValue->value);

        $this->expectException(QueryException::class);

        VillageSdgsIndicatorValue::query()->create([
            'village_id' => $village->id,
            'sdgs_indicator_id' => $indicator->id,
            'year' => 2026,
            'source_key' => SdgsSourceKeys::HEALTH_DISEASE,
            'calculation_status' => VillageSdgsIndicatorValue::STATUS_MISSING_SOURCE,
        ]);
    }

    public function test_indicator_value_status_and_source_key_are_controlled_and_other_village_values_are_isolated(): void
    {
        $firstVillage = $this->village('desa-satu');
        $secondVillage = $this->village('desa-dua');
        $indicator = $this->indicator();

        VillageSdgsIndicatorValue::query()->create([
            'village_id' => $firstVillage->id,
            'sdgs_indicator_id' => $indicator->id,
            'year' => 2026,
            'source_key' => SdgsSourceKeys::POPULATION_SUMMARY,
            'calculation_status' => VillageSdgsIndicatorValue::STATUS_MISSING_METADATA,
        ]);
        $secondValue = VillageSdgsIndicatorValue::query()->create([
            'village_id' => $secondVillage->id,
            'sdgs_indicator_id' => $indicator->id,
            'year' => 2026,
            'value' => -2.5,
            'source_key' => SdgsSourceKeys::POPULATION_SUMMARY,
            'calculation_status' => VillageSdgsIndicatorValue::STATUS_PARTIAL_SOURCE,
        ]);

        $this->assertSame(1, $firstVillage->sdgsIndicatorValues()->count());
        $this->assertSame(1, $secondVillage->sdgsIndicatorValues()->count());
        $this->assertSame('-2.500000', $secondValue->value);

        try {
            VillageSdgsIndicatorValue::query()->create([
                'village_id' => $secondVillage->id,
                'sdgs_indicator_id' => $indicator->id,
                'year' => 2027,
                'source_key' => 'unregistered.source',
            ]);
            $this->fail('Unregistered indicator-value source key was accepted.');
        } catch (LogicException) {
            $this->assertDatabaseCount('village_sdgs_indicator_values', 2);
        }

        $this->expectException(LogicException::class);

        VillageSdgsIndicatorValue::query()->create([
            'village_id' => $secondVillage->id,
            'sdgs_indicator_id' => $indicator->id,
            'year' => 2027,
            'source_key' => SdgsSourceKeys::POPULATION_SUMMARY,
            'calculation_status' => 'unknown',
        ]);
    }

    private function indicator(): SdgsIndicator
    {
        $standard = SdgsStandard::query()->create([
            'code' => 'sid-sdgs',
            'version' => 'test-'.uniqid(),
            'name' => 'Metadata SDGs Uji',
            'authority' => 'Otoritas Uji',
        ]);
        $goal = SdgsStandardGoal::query()->create([
            'sdgs_standard_id' => $standard->id,
            'goal_code' => 'goal-uji',
            'name' => 'Goal Uji',
        ]);

        return SdgsIndicator::query()->create([
            'sdgs_standard_id' => $standard->id,
            'sdgs_standard_goal_id' => $goal->id,
            'indicator_code' => 'indicator-uji',
            'name' => 'Indikator Uji',
        ]);
    }

    private function village(string $slug): Village
    {
        return Village::query()->create([
            'name' => 'Desa '.ucfirst($slug),
            'slug' => $slug,
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji',
        ]);
    }
}
