<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SdgsStandard extends Model
{
    public const METADATA_STATUS_INCOMPLETE = 'incomplete';

    public const METADATA_STATUS_VERIFIED = 'verified';

    public const METADATA_STATUSES = [
        self::METADATA_STATUS_INCOMPLETE,
        self::METADATA_STATUS_VERIFIED,
    ];

    protected $fillable = [
        'code',
        'version',
        'name',
        'authority',
        'authority_reference',
        'reference_url',
        'effective_from',
        'effective_until',
        'metadata_status',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_until' => 'date',
        'is_active' => 'boolean',
    ];

    public function goals(): HasMany
    {
        return $this->hasMany(SdgsStandardGoal::class)->orderBy('sort_order')->orderBy('id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(SdgsIndicator::class)->orderBy('sort_order')->orderBy('id');
    }

    public function calculationRuns(): HasMany
    {
        return $this->hasMany(VillageSdgsCalculationRun::class)->orderByDesc('year')->orderByDesc('id');
    }
}
