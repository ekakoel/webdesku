<?php

namespace App\Models;

use App\Support\SdgsSourceKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SdgsIndicatorSourceMapping extends Model
{
    public const STATUS_DIRECT = 'direct';

    public const STATUS_DERIVED = 'derived';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_MISSING = 'missing';

    public const STATUS_UNMAPPED = 'unmapped';

    public const STATUSES = [
        self::STATUS_DIRECT,
        self::STATUS_DERIVED,
        self::STATUS_PARTIAL,
        self::STATUS_MISSING,
        self::STATUS_UNMAPPED,
    ];

    protected $attributes = [
        'mapping_status' => self::STATUS_UNMAPPED,
    ];

    protected $fillable = [
        'sdgs_indicator_id',
        'source_key',
        'mapping_status',
        'field_mapping',
        'transformation_definition',
        'notes',
    ];

    protected $casts = [
        'field_mapping' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $mapping): void {
            if (! SdgsSourceKeys::exists($mapping->source_key)) {
                throw new LogicException('Source key SDGs harus berasal dari registry sumber yang terkontrol.');
            }

            if (! in_array($mapping->mapping_status, self::STATUSES, true)) {
                throw new LogicException('Status mapping SDGs tidak valid.');
            }
        });
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(SdgsIndicator::class, 'sdgs_indicator_id');
    }
}
