<?php

namespace App\Http\Requests;

use App\Models\Village;
use App\Models\VillageHamlet;
use App\Models\VillagePopulationDemographic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateVillagePopulationDemographicRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $villageId = Village::query()->orderBy('id')->value('id');
        $item = $this->route('village_population_demographic');

        return [
            'year' => ['required', 'integer', 'between:1990,2100'],
            'dimension' => ['required', 'string', Rule::in(array_keys(VillagePopulationDemographic::dimensionOptions()))],
            'village_hamlet_id' => [
                'nullable',
                'required_if:dimension,'.VillagePopulationDemographic::DIMENSION_HAMLET,
                'prohibited_unless:dimension,'.VillagePopulationDemographic::DIMENSION_HAMLET,
                Rule::exists('village_hamlets', 'id')->where('village_id', $villageId),
                function (string $attribute, mixed $value, \Closure $fail) use ($villageId): void {
                    if ($value && (! $villageId || ! VillageHamlet::query()->whereKey($value)->where('village_id', $villageId)->exists())) {
                        $fail('Banjar yang dipilih tidak tersedia untuk desa ini.');
                    }
                },
            ],
            'segment_key' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:[-:][a-z0-9]+)*$/',
                Rule::unique('village_population_demographics', 'segment_key')->ignore($item)->where(function ($query) use ($villageId) {
                    $query->where('village_id', $villageId)
                        ->where('year', $this->input('year'))
                        ->where('dimension', $this->input('dimension'))
                        ->where('gender', $this->input('gender'));
                }),
            ],
            'segment_label' => [
                'nullable',
                'required_unless:dimension,'.VillagePopulationDemographic::DIMENSION_HAMLET,
                'string',
                'max:120',
            ],
            'gender' => ['required', 'string', Rule::in(array_keys(VillagePopulationDemographic::genderOptions()))],
            'value' => ['required', 'integer', 'min:0'],
            'source' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $dimension = trim((string) $this->input('dimension'));
        $segmentLabel = Str::squish((string) $this->input('segment_label'));
        $hamletId = (int) $this->input('village_hamlet_id');

        $this->merge([
            'dimension' => $dimension,
            'gender' => trim((string) $this->input('gender')),
            'segment_label' => $segmentLabel !== '' ? $segmentLabel : null,
            'segment_key' => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET && $hamletId > 0
                ? 'hamlet:'.$hamletId
                : Str::slug($segmentLabel),
        ]);
    }
}
