<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class SdgsIndicator extends Model
{
    protected $fillable = [
        'sdgs_standard_id',
        'sdgs_standard_goal_id',
        'indicator_code',
        'name',
        'description',
        'unit',
        'direction',
        'numerator_definition',
        'denominator_definition',
        'formula_definition',
        'weight',
        'metadata',
        'authority_reference',
        'sort_order',
        'metadata_status',
    ];

    protected $casts = [
        'weight' => 'decimal:6',
        'metadata' => 'array',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $indicator): void {
            $goal = SdgsStandardGoal::query()
                ->select(['id', 'sdgs_standard_id'])
                ->find($indicator->sdgs_standard_goal_id);

            if (! $goal || (int) $goal->sdgs_standard_id !== (int) $indicator->sdgs_standard_id) {
                throw new LogicException('Indikator SDGs harus menggunakan standard yang sama dengan Goal SDGs-nya.');
            }
        });
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(SdgsStandard::class, 'sdgs_standard_id');
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(SdgsStandardGoal::class, 'sdgs_standard_goal_id');
    }

    public function sourceMappings(): HasMany
    {
        return $this->hasMany(SdgsIndicatorSourceMapping::class)->orderBy('id');
    }

    public function villageValues(): HasMany
    {
        return $this->hasMany(VillageSdgsIndicatorValue::class)->orderByDesc('year')->orderByDesc('id');
    }
}
