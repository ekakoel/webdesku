<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Village;
use App\Models\VillageApbdesItem;
use App\Models\VillageAsset;
use App\Models\VillageHamlet;
use App\Models\VillageInfographicItem;
use App\Models\VillageLandUseArea;
use App\Models\VillageOfficial;
use App\Models\VillagePopulation;
use App\Models\VillagePopulationDemographic;
use App\Models\VillagePopulationStat;
use App\Models\VillageSdgsScore;
use App\Support\SdgsGoals;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class VillageInformationService
{
    private const TABS = [
        'geografi' => ['label' => 'Geografi & Iklim'],
        'kependudukan' => ['label' => 'Kependudukan'],
        'infrastruktur' => ['label' => 'Infrastruktur'],
        'ekonomi' => ['label' => 'Ekonomi'],
        'pemerintahan' => ['label' => 'Pemerintahan Desa'],
        'kesehatan' => ['label' => 'Kesehatan'],
        'sdgs' => ['label' => 'SDGs Desa'],
        'aset' => ['label' => 'Aset Desa'],
    ];

    private const POPULATION_STAT_CATEGORIES = [
        VillagePopulationStat::CATEGORY_AGAMA,
        VillagePopulationStat::CATEGORY_PENDIDIKAN,
        VillagePopulationStat::CATEGORY_PEKERJAAN,
        VillagePopulationStat::CATEGORY_UMUR,
    ];

    public function build(?Village $village, array $filters): array
    {
        $tab = $this->normalizeTab($filters['tab'] ?? null);
        $type = (string) ($filters['type'] ?? 'all');
        $keyword = trim((string) ($filters['q'] ?? ''));
        $year = max(0, (int) ($filters['year'] ?? 0));
        $assetData = $this->buildAssets($village, $type, $keyword);
        $populationData = $this->buildPopulation($village, $tab === 'kependudukan' && $year > 0 ? $year : null);
        $governmentData = $this->buildGovernment($village, $tab === 'pemerintahan' && $year > 0 ? $year : 0);
        $apbdesData = $this->resolveApbdesDataset($village, $year);

        return [
            'village' => $village,
            ...$assetData,
            ...$populationData,
            'geographyData' => $this->buildGeography($village, $tab === 'geografi' && $year > 0 ? $year : null),
            'infrastructureData' => $this->buildInfrastructure($village),
            'economyData' => $this->buildEconomy($village, $tab === 'ekonomi' && $year > 0 ? $year : null),
            'governmentData' => $governmentData,
            'healthData' => $this->buildHealth($village, $tab === 'kesehatan' && $year > 0 ? $year : null),
            'sdgsData' => $this->buildSdgs($village, $tab === 'sdgs' && $year > 0 ? $year : null),
            'apbdesItems' => $apbdesData['items'],
            'apbdesSummary' => $apbdesData['summary'],
            'apbdesYears' => $apbdesData['years'],
            'selectedYear' => $apbdesData['selected_year'],
            'otherInfographics' => Schema::hasTable('village_infographic_items')
                ? $this->publishedInfographicItems($village)->orderBy('sort_order')->get()
                : collect(),
            'tab' => $tab,
            'tabs' => self::TABS,
            'type' => $type,
            'keyword' => $keyword,
            'year' => $year > 0 ? $year : null,
            'typeOptions' => VillageAsset::typeOptions(),
            'infographicGovernanceMeta' => $this->buildGovernanceMeta($village),
        ];
    }

    /**
     * Builds the canonical payload for the complete public infographics report.
     *
     * The report builder deliberately receives this prepared payload instead of
     * querying models itself. A supplied year constrains yearly domains; without
     * one, each domain resolves its latest published snapshot while population
     * history remains available through the canonical population collection.
     */
    public function buildReportData(?Village $village, array $filters = []): array
    {
        $year = max(0, (int) ($filters['year'] ?? 0));
        $requestedYear = $year > 0 ? $year : null;
        $type = (string) ($filters['type'] ?? 'all');
        $keyword = trim((string) ($filters['q'] ?? ''));
        $assets = collect();

        if ($village && Schema::hasTable('village_assets')) {
            $assets = $this->publishedAssets($village)
                ->when($type !== 'all', fn (Builder $query) => $query->where('type', $type))
                ->when($keyword !== '', function (Builder $query) use ($keyword) {
                    $query->where(fn (Builder $subQuery) => $subQuery
                        ->where('name', 'like', "%{$keyword}%")
                        ->orWhere('subcategory', 'like', "%{$keyword}%")
                        ->orWhere('address', 'like', "%{$keyword}%"));
                })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        }

        return [
            'village' => $village,
            'filters' => [
                'year' => $requestedYear,
                'type' => $type,
                'keyword' => $keyword,
            ],
            'assets' => $assets,
            'population' => $this->buildPopulation($village, $requestedYear),
            'geography' => $this->buildGeography($village, $requestedYear),
            'infrastructure' => $this->buildInfrastructure($village),
            'economy' => $this->buildEconomy($village, $requestedYear),
            'government' => $this->buildGovernment($village, $year),
            'health' => $this->buildHealth($village, $requestedYear),
            'sdgs' => $this->buildSdgs($village, $requestedYear),
        ];
    }

    private function normalizeTab(mixed $tab): string
    {
        $tab = (string) ($tab ?: 'kependudukan');
        $tab = $tab === 'penduduk' ? 'kependudukan' : $tab;

        return array_key_exists($tab, self::TABS) ? $tab : 'kependudukan';
    }

    private function buildAssets(?Village $village, string $type, string $keyword): array
    {
        $assets = $this->emptyPaginator();
        $mapItems = collect();
        if (Schema::hasTable('village_assets')) {
            $query = $this->publishedAssets($village)
                ->when($type !== 'all', fn (Builder $query) => $query->where('type', $type))
                ->when($keyword !== '', function (Builder $query) use ($keyword) {
                    $query->where(fn (Builder $subQuery) => $subQuery
                        ->where('name', 'like', "%{$keyword}%")
                        ->orWhere('subcategory', 'like', "%{$keyword}%")
                        ->orWhere('address', 'like', "%{$keyword}%"));
                });
            $mapItems = (clone $query)->whereNotNull('latitude')->whereNotNull('longitude')->take(400)->get()
                ->map(fn (VillageAsset $asset) => [
                    'id' => $asset->id, 'name' => $asset->name, 'type' => $asset->type,
                    'type_label' => $asset->typeLabel(), 'color' => $asset->typeColor(), 'subcategory' => $asset->subcategory,
                    'description' => Str::limit(strip_tags((string) $asset->description), 180), 'address' => $asset->address,
                    'latitude' => $asset->latitude, 'longitude' => $asset->longitude, 'map_url' => $asset->map_url,
                    'icon_url' => $asset->icon_url, 'contact_person' => $asset->contact_person, 'contact_phone' => $asset->contact_phone,
                ])->values();
            $assets = $query->paginate(6)->withQueryString();
        }

        return ['assets' => $assets, 'assetMapItems' => $mapItems];
    }

    private function buildPopulation(?Village $village, ?int $requestedYear): array
    {
        $populations = Schema::hasTable('village_populations')
            ? $this->publishedPopulations($village)->orderByDesc('year')->orderBy('sort_order')->get()
            : collect();
        $populationYears = $populations->pluck('year')->merge($this->publishedPopulationStats($village)->pluck('year'))->unique()->sortDesc()->values();
        $visibleRows = $requestedYear ? $populations->where('year', $requestedYear)->values() : $populations->values();
        $latestPopulation = $requestedYear ? $visibleRows->first() : $populations->first();
        $resolvedYear = $requestedYear ?? $latestPopulation?->year;
        $stats = $this->populationStats($village, $resolvedYear, self::POPULATION_STAT_CATEGORIES);
        $stats = collect(self::POPULATION_STAT_CATEGORIES)->mapWithKeys(fn (string $category) => [$category => $stats->get($category, collect())]);
        $demographics = [
            'hamlet' => $this->populationSegments($village, $resolvedYear, VillagePopulationDemographic::DIMENSION_HAMLET),
            'citizenship' => $this->populationSegments($village, $resolvedYear, VillagePopulationDemographic::DIMENSION_CITIZENSHIP),
            'ethnicity' => $this->populationSegments($village, $resolvedYear, VillagePopulationDemographic::DIMENSION_ETHNICITY),
        ];
        $householdHeadGender = $this->householdHeadGender($village, $resolvedYear);

        return [
            'populations' => $populations,
            'populationChartItems' => $visibleRows->sortBy('year')->values()->map(fn (VillagePopulation $item) => ['year' => (string) $item->year, 'male' => (int) $item->male, 'female' => (int) $item->female])->values(),
            'populationStatsByCategory' => $stats,
            'populationSummary' => $this->populationSummary($latestPopulation),
            'resolvedPopulationYear' => $resolvedYear,
            'populationDemographics' => $demographics,
            'householdHeadGender' => $householdHeadGender,
            'populationQualityWarnings' => $this->populationWarnings($latestPopulation, $demographics, $householdHeadGender),
            'populationYears' => $populationYears,
            'selectedPopulationYear' => $requestedYear,
            'latestPopulation' => $latestPopulation,
            'populationVisibleRows' => $visibleRows,
        ];
    }

    private function buildGeography(?Village $village, ?int $requestedYear): array
    {
        $hamletCount = $village && Schema::hasTable('village_hamlets')
            ? VillageHamlet::query()->where('village_id', $village->id)->where('is_active', true)->count()
            : null;
        $landUseYear = $requestedYear;
        $landUseItems = collect();
        if ($village && Schema::hasTable('village_land_use_areas')) {
            $query = $this->publishedLandUse($village);
            $landUseYear ??= $query->whereNotNull('fiscal_year')->max('fiscal_year');
            $landUseItems = $this->publishedLandUse($village)
                ->when($landUseYear !== null, fn (Builder $query) => $query->where('fiscal_year', $landUseYear), fn (Builder $query) => $query->whereNull('fiscal_year'))
                ->orderBy('sort_order')->orderBy('label')->get();
        }
        $climateYear = $requestedYear;
        $climateItems = collect();
        if ($village && Schema::hasTable('village_infographic_items')) {
            $query = $this->publishedInfographicItems($village)->where('category', 'geografi_iklim');
            $climateYear ??= (clone $query)->whereNotNull('year')->max('year');
            $climateItems = $query->where(function (Builder $query) use ($climateYear) {
                $query->whereNull('year');
                if ($climateYear !== null) {
                    $query->orWhere('year', $climateYear);
                }
            })->orderBy('sort_order')->orderBy('title')->get();
        }

        return [
            'area_km2' => $village?->area_km2 === null ? null : (float) $village->area_km2,
            'hamlet_count' => $hamletCount, 'land_use_items' => $landUseItems,
            'land_use_year' => $landUseYear === null ? null : (int) $landUseYear,
            'climate_items' => $climateItems, 'climate_year' => $climateYear === null ? null : (int) $climateYear,
            'latitude' => $village?->latitude === null ? null : (float) $village->latitude,
            'longitude' => $village?->longitude === null ? null : (float) $village->longitude,
        ];
    }

    private function buildInfrastructure(?Village $village): array
    {
        $sections = [
            'pendidikan' => ['label' => 'Sarana Pendidikan', 'empty_message' => 'Data sarana pendidikan belum tersedia.'],
            'kesehatan' => ['label' => 'Sarana Kesehatan', 'empty_message' => 'Data sarana kesehatan belum tersedia.'],
            'tempat_ibadah' => ['label' => 'Tempat Ibadah', 'empty_message' => 'Data tempat ibadah belum tersedia.'],
        ];
        $assets = $village && Schema::hasTable('village_assets')
            ? $this->publishedAssets($village)->whereIn('type', array_keys($sections))->get()->groupBy('type')
            : collect();
        foreach ($sections as $type => &$section) {
            $section['items'] = $assets->get($type, collect())->values();
            $section['count'] = $section['items']->count();
        }
        unset($section);

        return $sections;
    }

    private function buildEconomy(?Village $village, ?int $requestedYear): array
    {
        $facilities = $village && Schema::hasTable('village_assets')
            ? $this->publishedAssets($village)->whereIn('type', ['umkm', 'pasar'])->get()
            : collect();
        $years = collect();
        $jps = collect();
        $cooperatives = collect();
        $resolvedYear = $requestedYear;
        if ($village && Schema::hasTable('village_infographic_items')) {
            $query = $this->publishedInfographicItems($village)->whereIn('category', ['ekonomi_jps', 'ekonomi_koperasi']);
            $years = (clone $query)->whereNotNull('year')->select('year')->distinct()->orderByDesc('year')->pluck('year');
            $resolvedYear ??= $years->first();
            if ($resolvedYear !== null) {
                $items = $query->where('year', $resolvedYear)->orderBy('sort_order')->orderBy('title')->get()->groupBy('category');
                $jps = $items->get('ekonomi_jps', collect())->values();
                $cooperatives = $items->get('ekonomi_koperasi', collect())->values();
            }
        }

        return [
            'facilities' => $facilities, 'umkm_count' => $facilities->where('type', 'umkm')->count(), 'market_count' => $facilities->where('type', 'pasar')->count(),
            'economic_years' => $years, 'resolved_year' => $resolvedYear === null ? null : (int) $resolvedYear,
            'jps_items' => $jps, 'cooperative_items' => $cooperatives,
            'cooperative_total' => $cooperatives->sum(fn (VillageInfographicItem $item) => (float) $item->value),
        ];
    }

    private function buildGovernment(?Village $village, int $requestedYear): array
    {
        $apbdes = $this->resolveApbdesDataset($village, $requestedYear);

        return [
            'officials' => $village && Schema::hasTable('village_officials') ? $this->publishedOfficials($village)->get() : collect(),
            'apbdes_years' => $apbdes['years'], 'apbdes_year' => $apbdes['selected_year'], 'apbdes_items' => $apbdes['items'], 'apbdes_summary' => $apbdes['summary'],
            'regulations' => $village && Schema::hasTable('announcements') ? $this->publishedRegulations($village)->take(24)->get() : collect(),
        ];
    }

    private function buildHealth(?Village $village, ?int $requestedYear): array
    {
        $years = collect();
        $resolvedYear = $requestedYear;
        $items = collect();
        if ($village && Schema::hasTable('village_infographic_items')) {
            $query = $this->publishedInfographicItems($village)->where('category', 'kesehatan_penyakit');
            $years = (clone $query)->whereNotNull('year')->select('year')->distinct()->orderByDesc('year')->pluck('year');
            $resolvedYear ??= $years->first();
            if ($resolvedYear !== null) {
                $items = $query->where('year', $resolvedYear)->orderBy('sort_order')->orderBy('title')->get()
                    ->map(fn (VillageInfographicItem $item) => [
                        'title' => $item->title,
                        'value' => (float) $item->value,
                        'unit' => $item->unit,
                        'source' => $item->source,
                    ])->values();
            }
        }
        $units = $items->pluck('unit')->filter()->unique()->values();

        return ['years' => $years, 'resolved_year' => $resolvedYear === null ? null : (int) $resolvedYear, 'items' => $items, 'total_cases' => $units->count() === 1 && $units->first() === 'kasus' ? $items->sum('value') : null];
    }

    private function buildSdgs(?Village $village, ?int $requestedYear): array
    {
        $years = collect();
        $resolvedYear = $requestedYear;
        $snapshot = null;
        if ($village && Schema::hasTable('village_sdgs_scores')) {
            $query = VillageSdgsScore::query()->where('village_id', $village->id)->where('is_published', true);
            $years = (clone $query)->orderByDesc('year')->pluck('year');
            $resolvedYear ??= $years->first();
            $snapshot = $resolvedYear === null ? null : $query->where('year', $resolvedYear)->with('goalScores')->first();
        }
        $scores = $snapshot?->goalScores->keyBy('goal_number') ?? collect();
        $goals = collect(SdgsGoals::presentation())->map(fn (array $goal) => [
            ...$goal,
            'score' => $scores->has($goal['number']) ? (float) $scores->get($goal['number'])->score : null,
            'available' => $scores->has($goal['number']),
        ])->values();

        return [
            'years' => $years, 'resolved_year' => $resolvedYear === null ? null : (int) $resolvedYear,
            'overall_score' => $snapshot ? (float) $snapshot->overall_score : null, 'source' => $snapshot?->source,
            'score_mode' => $snapshot?->score_mode ?? VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED,
            'authority' => $snapshot?->authority, 'official_reference' => $snapshot?->official_reference, 'goals' => $goals,
        ];
    }

    private function populationStats(?Village $village, ?int $year, array $categories): mixed
    {
        if (! $village || ! $year || ! Schema::hasTable('village_population_stats')) {
            return collect();
        }

        return $this->publishedPopulationStats($village)->where('year', $year)->whereIn('category', $categories)
            ->orderBy('category')->orderBy('sort_order')->orderBy('label')->get()->groupBy('category');
    }

    private function populationSegments(?Village $village, ?int $year, string $dimension): mixed
    {
        if (! $village || ! $year || ! Schema::hasTable('village_population_demographics')) {
            return collect();
        }
        $rows = VillagePopulationDemographic::query()->where('is_published', true)->where('village_id', $village->id)
            ->when($dimension === VillagePopulationDemographic::DIMENSION_HAMLET, fn (Builder $query) => $query->with('hamlet'))
            ->where('year', $year)->where('dimension', $dimension)->orderBy('sort_order')->orderBy('segment_label')->orderBy('id')->get()
            ->filter(fn (VillagePopulationDemographic $row) => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET ? $row->hamlet?->name !== null : trim((string) $row->segment_label) !== '');

        return $rows->groupBy(fn (VillagePopulationDemographic $row) => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET ? 'hamlet-'.$row->village_hamlet_id : $row->segment_key)
            ->map(function ($segmentRows) use ($dimension) {
                $first = $segmentRows->first();
                $male = (int) $segmentRows->where('gender', VillagePopulationDemographic::GENDER_LAKI_LAKI)->sum('value');
                $female = (int) $segmentRows->where('gender', VillagePopulationDemographic::GENDER_PEREMPUAN)->sum('value');

                return ['key' => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET ? $first->village_hamlet_id : $first->segment_key, 'label' => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET ? $first->hamlet->name : $first->segment_label, 'male' => $male, 'female' => $female, 'total' => $male + $female];
            })->values();
    }

    private function householdHeadGender(?Village $village, ?int $year): array
    {
        if (! $village || ! $year || ! Schema::hasTable('village_population_stats')) {
            return ['available' => false, 'male' => 0, 'female' => 0, 'total' => 0];
        }
        $rows = $this->publishedPopulationStats($village)->where('year', $year)->where('category', VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER)->orderBy('sort_order')->orderBy('label')->get();
        $male = (int) $rows->filter(fn (VillagePopulationStat $row) => $this->populationGender($row->label) === VillagePopulationDemographic::GENDER_LAKI_LAKI)->sum('value');
        $female = (int) $rows->filter(fn (VillagePopulationStat $row) => $this->populationGender($row->label) === VillagePopulationDemographic::GENDER_PEREMPUAN)->sum('value');

        return ['available' => $rows->isNotEmpty(), 'male' => $male, 'female' => $female, 'total' => $male + $female];
    }

    private function populationGender(?string $label): ?string
    {
        $label = Str::squish(str_replace(['-', '_'], ' ', Str::lower(Str::ascii(trim((string) $label)))));

        return match ($label) {
            'laki laki', 'laki' => VillagePopulationDemographic::GENDER_LAKI_LAKI,
            'perempuan' => VillagePopulationDemographic::GENDER_PEREMPUAN,
            default => null,
        };
    }

    private function populationSummary(?VillagePopulation $population): array
    {
        if (! $population) {
            return ['available' => false, 'gender_ratio' => null];
        }

        return ['available' => true, 'gender_ratio' => (int) $population->female > 0 ? ((int) $population->male / (int) $population->female) * 100 : null];
    }

    private function populationWarnings(?VillagePopulation $population, array $demographics, array $householdHeadGender): array
    {
        if (! $population) {
            return [];
        }
        $warnings = [];
        foreach (['hamlet' => 'Jumlah penduduk menurut Dusun/Banjar belum sama dengan ringkasan penduduk.', 'citizenship' => 'Jumlah penduduk menurut kewarganegaraan belum sama dengan ringkasan penduduk.'] as $key => $message) {
            $rows = $demographics[$key] ?? collect();
            if ($rows->isNotEmpty() && ((int) $rows->sum('male') !== (int) $population->male || (int) $rows->sum('female') !== (int) $population->female)) {
                $warnings[] = $message;
            }
        }
        $ethnicity = $demographics['ethnicity'] ?? collect();
        if ($ethnicity->isNotEmpty() && (int) $ethnicity->sum('total') !== $population->total()) {
            $warnings[] = 'Jumlah penduduk menurut suku/etnis belum sama dengan total penduduk.';
        }
        if ($householdHeadGender['available'] && $householdHeadGender['total'] !== (int) $population->households) {
            $warnings[] = 'Total kepala keluarga berdasarkan jenis kelamin berbeda dari jumlah KK pada ringkasan penduduk.';
        }

        return $warnings;
    }

    private function resolveApbdesDataset(?Village $village, int $requestedYear): array
    {
        if (! Schema::hasTable('village_apbdes_items')) {
            return ['years' => collect(), 'selected_year' => null, 'items' => collect(), 'summary' => ['pendapatan' => 0, 'belanja' => 0, 'pembiayaan' => 0]];
        }
        $years = $this->publishedApbdes($village)->select('fiscal_year')->distinct()->orderByDesc('fiscal_year')->pluck('fiscal_year');
        $selectedYear = $requestedYear > 0 ? $requestedYear : (int) ($years->first() ?? 0);
        $items = $selectedYear > 0 ? $this->publishedApbdes($village)->where('fiscal_year', $selectedYear)->orderBy('type')->orderBy('sort_order')->get() : collect();

        return ['years' => $years, 'selected_year' => $selectedYear > 0 ? $selectedYear : null, 'items' => $items, 'summary' => ['pendapatan' => (int) $items->where('type', 'pendapatan')->sum('amount'), 'belanja' => (int) $items->where('type', 'belanja')->sum('amount'), 'pembiayaan' => (int) $items->where('type', 'pembiayaan')->sum('amount')]];
    }

    private function buildGovernanceMeta(?Village $village): array
    {
        $villageId = $village?->id;
        $updates = collect([
            $this->latestUpdate('villages', $villageId), $this->latestUpdate('village_assets', $villageId, 'is_published'),
            $this->latestUpdate('village_populations', $villageId, 'is_published'), $this->latestUpdate('village_population_stats', $villageId, 'is_published'),
            $this->latestUpdate('village_apbdes_items', $villageId, 'is_published'), $this->latestUpdate('village_infographic_items', $villageId, 'is_published'),
            $this->latestUpdate('village_land_use_areas', $villageId, 'is_published'),
        ])->filter();
        $lastUpdate = $updates->isNotEmpty() ? Carbon::parse($updates->max()) : null;

        return [
            'sources' => ['Data profil desa (master)' => 'Tabel villages', 'Data aset desa dan fasilitas' => 'Tabel village_assets', 'Data penduduk tahunan' => 'Tabel village_populations', 'Data statistik kategori penduduk' => 'Tabel village_population_stats', 'Data APBDes' => 'Tabel village_apbdes_items', 'Data infografis lainnya' => 'Tabel village_infographic_items', 'Data luas wilayah menurut penggunaan' => 'Tabel village_land_use_areas'],
            'period' => 'Periode mengikuti tahun data pada masing-masing tab.',
            'last_update' => $lastUpdate?->translatedFormat('d F Y, H:i').' WITA',
            'owner' => $village?->name ? "Pemerintah {$village->name}" : 'Pemerintah Desa',
            'note' => 'Mengacu prinsip Satu Data Indonesia (Perpres 39/2019), SPBE (Perpres 95/2018), dan keterbukaan informasi publik (UU 14/2008).',
        ];
    }

    private function latestUpdate(string $table, ?int $villageId, ?string $publishedColumn = null): ?string
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'updated_at')) {
            return null;
        }
        $query = DB::table($table);
        if ($villageId && Schema::hasColumn($table, 'village_id')) {
            $query->where('village_id', $villageId);
        } elseif ($villageId && $table === 'villages' && Schema::hasColumn($table, 'id')) {
            $query->where('id', $villageId);
        }
        if ($publishedColumn && Schema::hasColumn($table, $publishedColumn)) {
            $query->where($publishedColumn, true);
        }

        return $query->max('updated_at');
    }

    private function publishedAssets(?Village $village): Builder
    {
        return VillageAsset::query()->when(Schema::hasColumn('village_assets', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id))->orderBy('sort_order')->latest();
    }

    private function publishedPopulations(?Village $village): Builder
    {
        return VillagePopulation::query()->when(Schema::hasColumn('village_populations', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedPopulationStats(?Village $village): Builder
    {
        return VillagePopulationStat::query()->when(Schema::hasColumn('village_population_stats', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedLandUse(?Village $village): Builder
    {
        return VillageLandUseArea::query()->when(Schema::hasColumn('village_land_use_areas', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedInfographicItems(?Village $village): Builder
    {
        return VillageInfographicItem::query()->when(Schema::hasColumn('village_infographic_items', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedOfficials(?Village $village): Builder
    {
        return VillageOfficial::query()->when(Schema::hasColumn('village_officials', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id))->orderByDesc('is_highlighted')->orderBy('sort_order')->latest();
    }

    private function publishedRegulations(?Village $village): Builder
    {
        return Announcement::query()->when(Schema::hasColumn('announcements', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id))->where('type', Announcement::TYPE_PERATURAN)->latest();
    }

    private function publishedApbdes(?Village $village): Builder
    {
        return VillageApbdesItem::query()->when(Schema::hasColumn('village_apbdes_items', 'is_published'), fn (Builder $query) => $query->where('is_published', true))->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function emptyPaginator(): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, 10);
    }
}
