<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class VillageSdgsScore extends Model
{
    public const SCORE_MODE_LEGACY_UNVERIFIED = 'legacy_unverified';

    public const SCORE_MODE_OFFICIAL_IMPORT = 'official_import';

    public const SCORE_MODE_CALCULATED = 'calculated';

    public const SCORE_MODES = [self::SCORE_MODE_LEGACY_UNVERIFIED, self::SCORE_MODE_OFFICIAL_IMPORT, self::SCORE_MODE_CALCULATED];

    public const ADMIN_EDITABLE_SCORE_MODES = [self::SCORE_MODE_LEGACY_UNVERIFIED, self::SCORE_MODE_OFFICIAL_IMPORT];

    public const PROVENANCE_STATUS_LEGACY_UNVERIFIED = 'legacy_unverified';

    public const PROVENANCE_STATUS_DOCUMENTED = 'documented';

    public const PROVENANCE_STATUS_VERIFIED = 'verified';

    public const PROVENANCE_STATUSES = [
        self::PROVENANCE_STATUS_LEGACY_UNVERIFIED,
        self::PROVENANCE_STATUS_DOCUMENTED,
        self::PROVENANCE_STATUS_VERIFIED,
    ];

    protected $attributes = [
        'score_mode' => self::SCORE_MODE_LEGACY_UNVERIFIED,
        'provenance_status' => self::PROVENANCE_STATUS_LEGACY_UNVERIFIED,
    ];

    protected $fillable = [
        'village_id', 'year', 'overall_score', 'source', 'notes', 'is_published', 'published_at',
        'score_mode', 'sdgs_standard_id', 'calculation_run_id', 'authority', 'official_reference',
        'source_version', 'source_date', 'verified_at', 'provenance_status',
    ];

    protected $casts = [
        'year' => 'integer',
        'overall_score' => 'decimal:2',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'source_date' => 'date',
        'verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $score): void {
            if (! in_array($score->score_mode, self::SCORE_MODES, true)) {
                throw new LogicException('Mode skor SDGs tidak valid.');
            }

            if (! in_array($score->provenance_status, self::PROVENANCE_STATUSES, true)) {
                throw new LogicException('Status provenance skor SDGs tidak valid.');
            }

            if ($score->score_mode === self::SCORE_MODE_LEGACY_UNVERIFIED) {
                if ($score->calculation_run_id !== null) {
                    throw new LogicException('Skor SDGs legacy tidak boleh merujuk calculation run.');
                }

                return;
            }

            if ($score->score_mode === self::SCORE_MODE_OFFICIAL_IMPORT) {
                if ($score->calculation_run_id !== null || ! self::hasValue($score->authority) || ! self::hasValue($score->official_reference)) {
                    throw new LogicException('Official import SDGs memerlukan authority dan official reference tanpa calculation run.');
                }

                return;
            }

            if ($score->sdgs_standard_id === null || $score->calculation_run_id === null) {
                throw new LogicException('Skor SDGs calculated memerlukan standard dan calculation run.');
            }

            $run = VillageSdgsCalculationRun::query()->find($score->calculation_run_id);
            if (! $run
                || $run->status !== VillageSdgsCalculationRun::STATUS_COMPLETED
                || $run->village_id !== $score->village_id
                || $run->year !== $score->year
                || $run->sdgs_standard_id !== $score->sdgs_standard_id) {
                throw new LogicException('Calculation run SDGs harus completed dan cocok dengan desa, tahun, serta standard skor.');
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

    public function calculationRun(): BelongsTo
    {
        return $this->belongsTo(VillageSdgsCalculationRun::class, 'calculation_run_id');
    }

    public function goalScores(): HasMany
    {
        return $this->hasMany(VillageSdgsGoalScore::class)->orderBy('goal_number');
    }

    public function calculatedGoalAverage(): ?float
    {
        $scores = $this->relationLoaded('goalScores') ? $this->goalScores : $this->goalScores()->get();

        return $scores->count() === 18 ? round((float) $scores->avg('score'), 2) : null;
    }

    public function isCalculated(): bool
    {
        return $this->score_mode === self::SCORE_MODE_CALCULATED;
    }

    public function scoreModeLabel(): string
    {
        return match ($this->score_mode) {
            self::SCORE_MODE_OFFICIAL_IMPORT => 'Data Resmi Pemerintah',
            self::SCORE_MODE_CALCULATED => 'Hasil Perhitungan Sistem',
            default => 'Belum Terverifikasi',
        };
    }

    private static function hasValue(?string $value): bool
    {
        return trim((string) $value) !== '';
    }
}
