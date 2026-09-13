<?php

namespace App\Models;

use App\Support\SdgsSourceKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class VillageSdgsIndicatorValue extends Model
{
    public const SOURCE_TYPE_DOMAIN_SNAPSHOT = 'domain_snapshot';

    public const SOURCE_TYPE_EXTERNAL_OFFICIAL = 'external_official';

    public const SOURCE_TYPE_MANUAL_VERIFIED = 'manual_verified';

    public const SOURCE_TYPES = [
        self::SOURCE_TYPE_DOMAIN_SNAPSHOT,
        self::SOURCE_TYPE_EXTERNAL_OFFICIAL,
        self::SOURCE_TYPE_MANUAL_VERIFIED,
    ];

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_MISSING_SOURCE = 'missing_source';

    public const STATUS_MISSING_METADATA = 'missing_metadata';

    public const STATUS_PARTIAL_SOURCE = 'partial_source';

    public const STATUS_STANDARD_METADATA_INCOMPLETE = 'standard_metadata_incomplete';

    public const STATUS_NOT_CALCULABLE = 'not_calculable';

    public const STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_MISSING_SOURCE,
        self::STATUS_MISSING_METADATA,
        self::STATUS_PARTIAL_SOURCE,
        self::STATUS_STANDARD_METADATA_INCOMPLETE,
        self::STATUS_NOT_CALCULABLE,
    ];

    protected $attributes = [
        'source_type' => self::SOURCE_TYPE_DOMAIN_SNAPSHOT,
        'calculation_status' => self::STATUS_MISSING_METADATA,
    ];

    protected $fillable = [
        'village_id',
        'sdgs_indicator_id',
        'year',
        'value',
        'numerator',
        'denominator',
        'source_key',
        'source_type',
        'source_reference',
        'calculation_status',
        'source_lineage_snapshot',
        'observed_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'value' => 'decimal:6',
        'numerator' => 'decimal:6',
        'denominator' => 'decimal:6',
        'source_lineage_snapshot' => 'array',
        'observed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $value): void {
            if (! SdgsSourceKeys::exists($value->source_key)) {
                throw new LogicException('Source key nilai indikator SDGs harus berasal dari registry sumber yang terkontrol.');
            }

            if (! in_array($value->source_type, self::SOURCE_TYPES, true)) {
                throw new LogicException('Tipe sumber nilai indikator SDGs tidak valid.');
            }

            if (! in_array($value->calculation_status, self::STATUSES, true)) {
                throw new LogicException('Status nilai indikator SDGs tidak valid.');
            }
        });
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(SdgsIndicator::class, 'sdgs_indicator_id');
    }
}
