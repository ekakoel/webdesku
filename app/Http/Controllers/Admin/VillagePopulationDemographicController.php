<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVillagePopulationDemographicRequest;
use App\Http\Requests\UpdateVillagePopulationDemographicRequest;
use App\Models\Village;
use App\Models\VillageHamlet;
use App\Models\VillagePopulationDemographic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VillagePopulationDemographicController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->query('year', 0);
        $dimension = (string) $request->query('dimension', 'all');
        $village = $this->currentVillage();

        $items = VillagePopulationDemographic::query()
            ->with('hamlet')
            ->where('village_id', $village?->id ?? 0)
            ->when($year > 0, fn ($query) => $query->where('year', $year))
            ->when($dimension !== 'all', fn ($query) => $query->where('dimension', $dimension))
            ->orderByDesc('year')
            ->orderBy('dimension')
            ->orderBy('sort_order')
            ->orderBy('segment_label')
            ->paginate(20)
            ->withQueryString();

        return view('admin.village-population-demographics.index', [
            'items' => $items,
            'years' => VillagePopulationDemographic::query()->where('village_id', $village?->id ?? 0)->select('year')->distinct()->orderByDesc('year')->pluck('year'),
            'year' => $year > 0 ? $year : null,
            'dimension' => $dimension,
            'dimensionOptions' => VillagePopulationDemographic::dimensionOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.village-population-demographics.create', $this->formData(new VillagePopulationDemographic));
    }

    public function store(StoreVillagePopulationDemographicRequest $request): RedirectResponse
    {
        $village = $this->currentVillage();
        if (! $village) {
            return back()->withErrors(['year' => 'Data desa belum tersedia.'])->withInput();
        }

        VillagePopulationDemographic::query()->create($this->persistenceData($request->validated(), $village));

        return redirect()->route('admin.village-population-demographics.index')
            ->with('status', 'Data demografi penduduk berhasil ditambahkan.');
    }

    public function edit(VillagePopulationDemographic $villagePopulationDemographic): View
    {
        $village = $this->currentVillage();
        if (! $village || $villagePopulationDemographic->village_id !== $village->id) {
            abort(404);
        }

        return view('admin.village-population-demographics.edit', $this->formData($villagePopulationDemographic));
    }

    public function update(UpdateVillagePopulationDemographicRequest $request, VillagePopulationDemographic $villagePopulationDemographic): RedirectResponse
    {
        $village = $this->currentVillage();
        if (! $village || $villagePopulationDemographic->village_id !== $village->id) {
            abort(404);
        }

        $villagePopulationDemographic->update($this->persistenceData(
            $request->validated(),
            $village,
            $villagePopulationDemographic,
        ));

        return redirect()->route('admin.village-population-demographics.index')
            ->with('status', 'Data demografi penduduk berhasil diperbarui.');
    }

    public function destroy(VillagePopulationDemographic $villagePopulationDemographic): RedirectResponse
    {
        $village = $this->currentVillage();
        if (! $village || $villagePopulationDemographic->village_id !== $village->id) {
            abort(404);
        }

        $villagePopulationDemographic->delete();

        return redirect()->route('admin.village-population-demographics.index')
            ->with('status', 'Data demografi penduduk berhasil dihapus.');
    }

    private function formData(VillagePopulationDemographic $item): array
    {
        $village = $this->currentVillage();

        return [
            'item' => $item,
            'hamlets' => $village
                ? VillageHamlet::query()->where('village_id', $village->id)->where('is_active', true)->orderBy('name')->get()
                : collect(),
            'dimensionOptions' => VillagePopulationDemographic::dimensionOptions(),
            'genderOptions' => VillagePopulationDemographic::genderOptions(),
        ];
    }

    private function persistenceData(array $data, Village $village, ?VillagePopulationDemographic $existing = null): array
    {
        $isHamlet = $data['dimension'] === VillagePopulationDemographic::DIMENSION_HAMLET;
        $isPublished = (bool) ($data['is_published'] ?? false);

        return [
            ...$data,
            'village_id' => $village->id,
            'village_hamlet_id' => $isHamlet ? (int) $data['village_hamlet_id'] : null,
            'segment_key' => $isHamlet ? 'hamlet:'.(int) $data['village_hamlet_id'] : $data['segment_key'],
            'segment_label' => $isHamlet ? null : $data['segment_label'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($existing?->published_at ?? now()) : null,
        ];
    }

    private function currentVillage(): ?Village
    {
        return Village::query()->orderBy('id')->first();
    }
}
