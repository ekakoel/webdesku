<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageSdgsGoalScore extends Model
{
    protected $fillable = ['village_sdgs_score_id', 'goal_number', 'score'];

    protected $casts = [
        'goal_number' => 'integer',
        'score' => 'decimal:2',
    ];

    public function sdgsScore(): BelongsTo
    {
        return $this->belongsTo(VillageSdgsScore::class, 'village_sdgs_score_id');
    }
}
