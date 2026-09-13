<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVillageSdgsScoreRequest;
use App\Http\Requests\UpdateVillageSdgsScoreRequest;
use App\Models\Village;
use App\Models\VillageSdgsScore;
use App\Support\SdgsGoals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VillageSdgsScoreController extends Controller
{
    public function index(): View
    {
        $village = $this->currentVillage();
        $scores = VillageSdgsScore::query()
            ->where('village_id', $village?->id ?? 0)
            ->withCount('goalScores')
            ->orderByDesc('year')
            ->paginate(20);

        return view('admin.village-sdgs-scores.index', compact('scores'));
    }

    public function create(): View
    {
        return view('admin.village-sdgs-scores.create', $this->formData(new VillageSdgsScore));
    }

    public function store(StoreVillageSdgsScoreRequest $request): RedirectResponse
    {
        $village = $this->currentVillage();
        if (! $village) {
            return back()->withErrors(['year' => 'Data desa belum tersedia.'])->withInput();
        }

        DB::transaction(function () use ($request, $village): void {
            $score = VillageSdgsScore::query()->create($this->snapshotData($request->validated(), $village));
            $this->syncGoalScores($score, $request->validated('goals', []));
        });

        return redirect()->route('admin.village-sdgs-scores.index')->with('status', 'Snapshot SDGs Desa berhasil ditambahkan.');
    }

    public function edit(VillageSdgsScore $villageSdgsScore): View
    {
        $this->ensureCurrentVillage($villageSdgsScore);
        $villageSdgsScore->load('goalScores');

        return view('admin.village-sdgs-scores.edit', $this->formData($villageSdgsScore));
    }

    public function update(UpdateVillageSdgsScoreRequest $request, VillageSdgsScore $villageSdgsScore): RedirectResponse
    {
        $village = $this->ensureCurrentVillage($villageSdgsScore);
        abort_if($villageSdgsScore->isCalculated(), 403);

        DB::transaction(function () use ($request, $villageSdgsScore, $village): void {
            $villageSdgsScore->update($this->snapshotData($request->validated(), $village, $villageSdgsScore));
            $this->syncGoalScores($villageSdgsScore, $request->validated('goals', []));
        });

        return redirect()->route('admin.village-sdgs-scores.index')->with('status', 'Snapshot SDGs Desa berhasil diperbarui.');
    }

    public function destroy(VillageSdgsScore $villageSdgsScore): RedirectResponse
    {
        $this->ensureCurrentVillage($villageSdgsScore);
        $villageSdgsScore->delete();

        return redirect()->route('admin.village-sdgs-scores.index')->with('status', 'Snapshot SDGs Desa berhasil dihapus.');
    }

    private function formData(VillageSdgsScore $score): array
    {
        return [
            'score' => $score,
            'goals' => SdgsGoals::all(),
            'goalValues' => $score->relationLoaded('goalScores')
                ? $score->goalScores->pluck('score', 'goal_number')->all()
                : [],
            'isSystemManaged' => $score->isCalculated(),
        ];
    }

    private function snapshotData(array $data, Village $village, ?VillageSdgsScore $existing = null): array
    {
        $isPublished = (bool) ($data['is_published'] ?? false);
        $scoreMode = $data['score_mode'] ?? VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED;
        $isOfficialImport = $scoreMode === VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT;

        return [
            'village_id' => $village->id,
            'year' => $data['year'],
            'overall_score' => $data['overall_score'],
            'source' => $data['source'] ?? null,
            'notes' => $data['notes'] ?? null,
            'score_mode' => $scoreMode,
            'authority' => $isOfficialImport ? $data['authority'] : null,
            'official_reference' => $isOfficialImport ? $data['official_reference'] : null,
            'source_version' => $isOfficialImport ? ($data['source_version'] ?? null) : null,
            'source_date' => $isOfficialImport ? ($data['source_date'] ?? null) : null,
            'verified_at' => $isOfficialImport ? ($existing?->verified_at ?? now()) : null,
            'provenance_status' => $isOfficialImport
                ? VillageSdgsScore::PROVENANCE_STATUS_VERIFIED
                : VillageSdgsScore::PROVENANCE_STATUS_LEGACY_UNVERIFIED,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($existing?->published_at ?? now()) : null,
        ];
    }

    private function syncGoalScores(VillageSdgsScore $score, array $values): void
    {
        foreach (SdgsGoals::numbers() as $goalNumber) {
            $value = $values[$goalNumber] ?? null;

            if ($value === null || $value === '') {
                $score->goalScores()->where('goal_number', $goalNumber)->delete();

                continue;
            }

            $score->goalScores()->updateOrCreate(
                ['goal_number' => $goalNumber],
                ['score' => $value],
            );
        }
    }

    private function ensureCurrentVillage(VillageSdgsScore $score): Village
    {
        $village = $this->currentVillage();
        abort_unless($village && $score->village_id === $village->id, 404);

        return $village;
    }

    private function currentVillage(): ?Village
    {
        return Village::query()->orderBy('id')->first();
    }
}
