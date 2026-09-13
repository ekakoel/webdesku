<?php

namespace App\Http\Requests;

use App\Models\Village;
use Illuminate\Validation\Rule;

class UpdateVillageSdgsScoreRequest extends VillageSdgsScoreRequest
{
    public function rules(): array
    {
        $villageId = Village::query()->orderBy('id')->value('id');
        $score = $this->route('village_sdgs_score');

        return [
            ...$this->baseRules(),
            'year' => ['required', 'integer', 'between:1990,2100', Rule::unique('village_sdgs_scores', 'year')->where('village_id', $villageId)->ignore($score)],
        ];
    }
}
