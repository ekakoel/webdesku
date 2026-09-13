<?php

namespace App\Http\Requests;

use App\Models\Village;
use Illuminate\Validation\Rule;

class StoreVillageSdgsScoreRequest extends VillageSdgsScoreRequest
{
    public function rules(): array
    {
        $villageId = Village::query()->orderBy('id')->value('id');

        return [
            ...$this->baseRules(),
            'year' => ['required', 'integer', 'between:1990,2100', Rule::unique('village_sdgs_scores', 'year')->where('village_id', $villageId)],
        ];
    }
}
