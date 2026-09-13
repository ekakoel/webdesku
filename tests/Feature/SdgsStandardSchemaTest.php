<?php

namespace Tests\Feature;

use App\Models\SdgsIndicator;
use App\Models\SdgsStandard;
use App\Models\SdgsStandardGoal;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SdgsStandardSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_defaults_to_incomplete_metadata_and_is_unique_by_code_and_version(): void
    {
        $standard = $this->standard('sid-sdgs', '2025');
        $standard->refresh();

        $this->assertSame(SdgsStandard::METADATA_STATUS_INCOMPLETE, $standard->metadata_status);
        $this->assertFalse($standard->is_active);

        $this->expectException(QueryException::class);

        $this->standard('sid-sdgs', '2025');
    }

    public function test_standard_has_multiple_goals_and_goal_identity_is_unique_per_standard(): void
    {
        $standard = $this->standard('sid-sdgs', '2025');
        $firstGoal = $this->goal($standard, 'poverty', 1);
        $secondGoal = $this->goal($standard, 'hunger', 2);

        $this->assertTrue($standard->goals()->whereKey($firstGoal)->exists());
        $this->assertTrue($standard->goals()->whereKey($secondGoal)->exists());

        $this->expectException(QueryException::class);

        $this->goal($standard, 'poverty', 3);
    }

    public function test_goal_code_can_repeat_for_another_standard_and_is_not_limited_to_eighteen(): void
    {
        $firstStandard = $this->standard('sid-sdgs', '2025');
        $secondStandard = $this->standard('sid-sdgs', '2026');

        $this->goal($firstStandard, 'goal-catalogue', 19);
        $secondGoal = $this->goal($secondStandard, 'goal-catalogue', 19);

        $this->assertSame(19, $secondGoal->goal_number);
        $this->assertDatabaseCount('sdgs_standard_goals', 2);
    }

    public function test_indicator_belongs_to_its_standard_and_goal_with_nullable_formula_metadata(): void
    {
        $standard = $this->standard('sid-sdgs', '2025');
        $goal = $this->goal($standard, 'poverty', 1);
        $indicator = $this->indicator($standard, $goal, '1.1.1');
        $indicator->refresh();

        $this->assertTrue($standard->indicators()->whereKey($indicator)->exists());
        $this->assertTrue($goal->indicators()->whereKey($indicator)->exists());
        $this->assertSame(SdgsStandard::METADATA_STATUS_INCOMPLETE, $indicator->metadata_status);
        $this->assertNull($indicator->formula_definition);
        $this->assertNull($indicator->weight);
        $this->assertNull($indicator->numerator_definition);
        $this->assertNull($indicator->denominator_definition);
    }

    public function test_indicator_code_is_unique_within_a_standard_but_can_repeat_for_another_standard(): void
    {
        $firstStandard = $this->standard('sid-sdgs', '2025');
        $firstGoal = $this->goal($firstStandard, 'poverty', 1);
        $this->indicator($firstStandard, $firstGoal, '1.1.1');

        $secondStandard = $this->standard('sid-sdgs', '2026');
        $secondGoal = $this->goal($secondStandard, 'poverty', 1);
        $secondIndicator = $this->indicator($secondStandard, $secondGoal, '1.1.1');

        $this->assertSame('1.1.1', $secondIndicator->indicator_code);

        $this->expectException(QueryException::class);

        $this->indicator($firstStandard, $firstGoal, '1.1.1');
    }

    public function test_indicator_cannot_use_a_goal_from_another_standard(): void
    {
        $firstStandard = $this->standard('sid-sdgs', '2025');
        $secondStandard = $this->standard('sid-sdgs', '2026');
        $secondGoal = $this->goal($secondStandard, 'poverty', 1);

        $this->expectException(LogicException::class);

        $this->indicator($firstStandard, $secondGoal, '1.1.1');
    }

    private function standard(string $code, string $version): SdgsStandard
    {
        return SdgsStandard::query()->create([
            'code' => $code,
            'version' => $version,
            'name' => 'Metadata SDGs '.$version,
            'authority' => 'Otoritas Uji',
        ]);
    }

    private function goal(SdgsStandard $standard, string $code, ?int $number): SdgsStandardGoal
    {
        return SdgsStandardGoal::query()->create([
            'sdgs_standard_id' => $standard->id,
            'goal_code' => $code,
            'goal_number' => $number,
            'name' => 'Goal '.$code,
        ]);
    }

    private function indicator(SdgsStandard $standard, SdgsStandardGoal $goal, string $code): SdgsIndicator
    {
        return SdgsIndicator::query()->create([
            'sdgs_standard_id' => $standard->id,
            'sdgs_standard_goal_id' => $goal->id,
            'indicator_code' => $code,
            'name' => 'Indikator '.$code,
        ]);
    }
}
