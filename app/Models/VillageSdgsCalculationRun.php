<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class VillageSdgsCalculationRun extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_INCOMPLETE = 'incomplete';

    public const STATUS_NOT_CALCULABLE = 'not_calculable';

    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_INCOMPLETE, self::STATUS_NOT_CALCULABLE, self::STATUS_COMPLETED];

    public const COMPLETENESS_STANDARD_METADATA_INCOMPLETE = 'standard_metadata_incomplete';

    public const COMPLETENESS_MISSING_SOURCES = 'missing_sources';

    public const COMPLETENESS_PARTIAL = 'partial';

    public const COMPLETENESS_COMPLETE = 'complete';

    public const COMPLETENESS_STATUSES = [
        self::COMPLETENESS_STANDARD_METADATA_INCOMPLETE,
        self::COMPLETENESS_MISSING_SOURCES,
        self::COMPLETENESS_PARTIAL,
        self::COMPLETENESS_COMPLETE,
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'metadata_status' => SdgsStandard::METADATA_STATUS_INCOMPLETE,
        'completeness_status' => self::COMPLETENESS_STANDARD_METADATA_INCOMPLETE,
    ];

    protected $fillable = [
        'village_id', 'sdgs_standard_id', 'year', 'status', 'metadata_status', 'completeness_status',
        'started_at', 'calculated_at', 'source_snapshot', 'result_snapshot', 'notes',
    ];

    protected $casts = [
        'year' => 'integer', 'started_at' => 'datetime', 'calculated_at' => 'datetime',
        'source_snapshot' => 'array', 'result_snapshot' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $run): void {
            if (! in_array($run->status, self::STATUSES, true)) {
                throw new LogicException('Status calculation run SDGs tidak valid.');
            }

            if (! in_array($run->metadata_status, SdgsStandard::METADATA_STATUSES, true)) {
                throw new LogicException('Status metadata calculation run SDGs tidak valid.');
            }

            if (! in_array($run->completeness_status, self::COMPLETENESS_STATUSES, true)) {
                throw new LogicException('Status kelengkapan calculation run SDGs tidak valid.');
            }

            if ($run->exists && $run->getOriginal('status') === self::STATUS_COMPLETED && $run->isDirty()) {
                throw new LogicException('Calculation run SDGs yang completed bersifat immutable.');
            }
        });
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(SdgsStandard::class, 'sdgs_standard_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(VillageSdgsScore::class, 'calculation_run_id');
    }
}
