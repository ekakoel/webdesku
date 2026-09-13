<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SdgsStandardGoal extends Model
{
    protected $fillable = [
        'sdgs_standard_id',
        'goal_code',
        'goal_number',
        'name',
        'description',
        'sort_order',
    ];

    protected $casts = [
        'goal_number' => 'integer',
        'sort_order' => 'integer',
    ];

    public function standard(): BelongsTo
    {
        return $this->belongsTo(SdgsStandard::class, 'sdgs_standard_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(SdgsIndicator::class)->orderBy('sort_order')->orderBy('id');
    }
}
