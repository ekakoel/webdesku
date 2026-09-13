<?php

namespace App\Http\Requests;

use App\Models\VillageSdgsScore;
use App\Support\SdgsGoals;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class VillageSdgsScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function baseRules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:1990,2100'],
            'overall_score' => ['required', 'numeric', 'min:0'],
            'source' => ['nullable', 'string', 'max:255'],
            'score_mode' => ['required', Rule::in(VillageSdgsScore::ADMIN_EDITABLE_SCORE_MODES)],
            'authority' => ['nullable', 'string', 'max:255', 'required_if:score_mode,'.VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT],
            'official_reference' => ['nullable', 'string', 'max:255', 'required_if:score_mode,'.VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT],
            'source_version' => ['nullable', 'string', 'max:255'],
            'source_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
            'goals' => ['nullable', 'array'],
            'goals.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $goals = collect((array) $this->input('goals', []))
            ->map(fn ($score) => is_string($score) && trim($score) === '' ? null : $score)
            ->all();

        $scoreMode = $this->input('score_mode');

        $this->merge([
            'goals' => $goals,
            'score_mode' => is_string($scoreMode) && trim($scoreMode) !== ''
                ? $scoreMode
                : VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED,
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach (array_keys((array) $this->input('goals', [])) as $goalNumber) {
                if (! in_array((int) $goalNumber, SdgsGoals::numbers(), true)) {
                    $validator->errors()->add('goals', 'Nomor Goal SDGs harus antara 1 sampai 18.');

                    return;
                }
            }
        });
    }
}
