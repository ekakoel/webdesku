<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillagePopulationDemographic extends Model
{
    public const DIMENSION_HAMLET = 'hamlet';

    public const DIMENSION_CITIZENSHIP = 'citizenship';

    public const DIMENSION_ETHNICITY = 'ethnicity';

    public const GENDER_LAKI_LAKI = 'laki_laki';

    public const GENDER_PEREMPUAN = 'perempuan';

    public const DIMENSIONS = [
        self::DIMENSION_HAMLET => 'Penduduk Menurut Banjar',
        self::DIMENSION_CITIZENSHIP => 'Penduduk Menurut Kewarganegaraan',
        self::DIMENSION_ETHNICITY => 'Penduduk Menurut Suku/Etnis',
    ];

    public const GENDERS = [
        self::GENDER_LAKI_LAKI => 'Laki-laki',
        self::GENDER_PEREMPUAN => 'Perempuan',
    ];

    protected $fillable = [
        'village_id',
        'year',
        'dimension',
        'segment_key',
        'segment_label',
        'village_hamlet_id',
        'gender',
        'value',
        'source',
        'notes',
        'sort_order',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'value' => 'integer',
        'sort_order' => 'integer',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(VillageHamlet::class, 'village_hamlet_id');
    }

    public static function dimensionOptions(): array
    {
        return self::DIMENSIONS;
    }

    public static function genderOptions(): array
    {
        return self::GENDERS;
    }

    public function dimensionLabel(): string
    {
        return self::DIMENSIONS[$this->dimension] ?? ucfirst($this->dimension);
    }

    public function genderLabel(): string
    {
        return self::GENDERS[$this->gender] ?? ucfirst(str_replace('_', ' ', $this->gender));
    }
}
