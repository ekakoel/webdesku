@extends('web.web')

@section('content')
<section class="section-wrap">
    <div class="container-grid page-section-stack">
        <article class="page-hero section-card">
            <div>
                <small>Infografis Desa</small>
                <h1>Infografis Desa</h1>
                <p>Data visual desa meliputi aset, penduduk, dan indikator penting lainnya.</p>
            </div>
            @if ($tab === 'aset')
                <div class="page-hero__actions">
                    <form method="GET" action="{{ route('infografis') }}" class="page-hero-filter page-hero-filter--search-type">
                        <input type="hidden" name="tab" value="aset">
                        <input type="text" name="q" value="{{ $keyword }}" placeholder="Cari aset/UMKM/fasilitas...">
                        <select name="type">
                            <option value="all" @selected($type === 'all')>Semua Tipe</option>
                            @foreach ($typeOptions as $key => $option)
                                <option value="{{ $key }}" @selected($type === $key)>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        <button type="submit">Filter</button>
                        <a href="{{ route('infografis', ['tab' => 'aset']) }}">Reset</a>
                    </form>
                </div>
            @elseif ($tab === 'kependudukan')
                <div class="page-hero__actions">
                    <form method="GET" action="{{ route('infografis') }}" class="page-hero-filter page-hero-filter--year">
                        <input type="hidden" name="tab" value="kependudukan">
                        <label for="populationYear">Tahun Data</label>
                        <div>
                            <select id="populationYear" name="year">
                                <option value="">Semua Tahun</option>
                                @foreach (($populationYears ?? collect()) as $yearOption)
                                    <option value="{{ $yearOption }}" @selected((int) ($selectedPopulationYear ?? 0) === (int) $yearOption)>{{ $yearOption }}</option>
                                @endforeach
                            </select>
                            <button type="submit">Tampilkan</button>
                        </div>
                    </form>
                </div>
            @elseif ($tab === 'ekonomi')
                <div class="page-hero__actions">
                    <form method="GET" action="{{ route('infografis') }}" class="page-hero-filter page-hero-filter--year">
                        <input type="hidden" name="tab" value="ekonomi">
                        <label for="economicYear">Tahun Data</label>
                        <div>
                            <select id="economicYear" name="year">
                                <option value="">Tahun Terbaru</option>
                                @foreach ($economyData['economic_years'] as $yearOption)
                                    <option value="{{ $yearOption }}" @selected((int) ($economyData['resolved_year'] ?? 0) === (int) $yearOption)>{{ $yearOption }}</option>
                                @endforeach
                            </select>
                            <button type="submit">Tampilkan</button>
                        </div>
                    </form>
                </div>
            @elseif ($tab === 'pemerintahan')
                <div class="page-hero__actions">
                    <form method="GET" action="{{ route('infografis') }}" class="page-hero-filter page-hero-filter--year">
                        <input type="hidden" name="tab" value="pemerintahan">
                        <label for="governmentYear">Tahun APB Desa</label>
                        <div>
                            <select id="governmentYear" name="year">
                                <option value="">Tahun Terbaru</option>
                                @foreach ($governmentData['apbdes_years'] as $yearOption)
                                    <option value="{{ $yearOption }}" @selected((int) ($governmentData['apbdes_year'] ?? 0) === (int) $yearOption)>{{ $yearOption }}</option>
                                @endforeach
                            </select>
                            <button type="submit">Tampilkan</button>
                        </div>
                    </form>
                </div>
            @elseif ($tab === 'kesehatan')
                <div class="page-hero__actions">
                    <form method="GET" action="{{ route('infografis') }}" class="page-hero-filter page-hero-filter--year">
                        <input type="hidden" name="tab" value="kesehatan">
                        <label for="healthYear">Tahun Data</label>
                        <div>
                            <select id="healthYear" name="year">
                                <option value="">Tahun Terbaru</option>
                                @foreach ($healthData['years'] as $yearOption)
                                    <option value="{{ $yearOption }}" @selected((int) ($healthData['resolved_year'] ?? 0) === (int) $yearOption)>{{ $yearOption }}</option>
                                @endforeach
                            </select>
                            <button type="submit">Tampilkan</button>
                        </div>
                    </form>
                </div>
            @elseif ($tab === 'sdgs')
                <div class="page-hero__actions">
                    <form method="GET" action="{{ route('infografis') }}" class="page-hero-filter page-hero-filter--year">
                        <input type="hidden" name="tab" value="sdgs">
                        <label for="sdgsYear">Tahun Data</label>
                        <div>
                            <select id="sdgsYear" name="year">
                                <option value="">Tahun Terbaru</option>
                                @foreach ($sdgsData['years'] as $yearOption)
                                    <option value="{{ $yearOption }}" @selected((int) ($sdgsData['resolved_year'] ?? 0) === (int) $yearOption)>{{ $yearOption }}</option>
                                @endforeach
                            </select>
                            <button type="submit">Tampilkan</button>
                        </div>
                    </form>
                </div>
            @endif
            <div class="page-hero__actions">
                <a href="{{ route('infografis.pdf', request()->query()) }}" class="btn-secondary">Download PDF</a>
                <a href="{{ route('infografis.excel', request()->query()) }}" class="btn-secondary">Download Excel</a>
            </div>
        </article>

        <div class="infographic-tabs">
            @foreach ($tabs as $key => $item)
                <a href="{{ route('infografis', ['tab' => $key]) }}" class="{{ $tab === $key ? 'is-active' : '' }}">{{ $item['label'] }}</a>
            @endforeach
        </div>

    </div>
</section>

@if ($tab === 'aset')
    <section class="section-wrap infographic-map-full">
        <article class="infographic-map-shell">
            <div class="container-grid">
                <div class="infographic-map-shell__head">
                    <h2>Peta Aset Desa</h2>
                    <p>Klik marker untuk melihat detail lokasi dan buka rute Google Maps.</p>
                </div>
            </div>
            <div class="container-grid">
                <article class="section-card infographic-map-card-shell">
                    <div class="infographic-map-stage">
                        <div id="asset-map" class="infographic-map infographic-map--full"></div>

                        <div class="map-search-box">
                            <label for="asset-map-search">Cari lokasi/aset</label>
                            <div class="map-search-box__row">
                                <input id="asset-map-search" type="text" placeholder="Contoh: Balai Banjar, Pasar..." autocomplete="off">
                                <button type="button" id="asset-map-search-clear" aria-label="Bersihkan pencarian">Reset</button>
                            </div>
                            <div id="asset-map-search-results" class="map-search-results" hidden></div>
                        </div>
                    </div>
                    <aside class="map-side-panel map-side-panel--bottom" id="asset-map-info-panel">
                        <div class="map-side-panel__head">
                            <div>
                                <h3>Ringkasan Aset</h3>
                                <p>Jumlah titik sesuai layer aktif.</p>
                            </div>
                        </div>
                        <div class="infographic-legend">
                            <span class="infographic-legend__total">
                                <i style="background:#0c3f7f"></i>
                                Total Aset: <strong id="asset-map-total">0</strong>
                            </span>
                            @foreach ($typeOptions as $key => $option)
                                <span data-asset-legend-type="{{ $key }}">
                                    <i style="background: {{ $option['color'] }}"></i>
                                    {{ $option['label'] }}
                                    <strong id="asset-map-count-{{ $key }}">0</strong>
                                </span>
                            @endforeach
                        </div>
                    </aside>
                </article>
            </div>
        </article>
    </section>

    <section class="section-wrap section-wrap--last">
        <div class="container-grid">
            @if ($assets->isEmpty())
                <article class="section-card" style="padding: 1rem;">
                    <p style="margin: 0; color: #6b7280;">Belum ada data aset desa yang sesuai filter.</p>
                </article>
            @else
                @php
                    $assetTypeIcons = [
                        'aset_desa' => 'fa-solid fa-landmark',
                        'umkm' => 'fa-solid fa-store',
                        'fasilitas_umum' => 'fa-solid fa-building',
                        'pasar' => 'fa-solid fa-shop',
                        'pendidikan' => 'fa-solid fa-school',
                        'kesehatan' => 'fa-solid fa-hospital',
                        'lainnya' => 'fa-solid fa-location-dot',
                    ];
                @endphp
                <div class="infographic-grid">
                    @foreach ($assets as $asset)
                        @php
                            $shortDesc = \Illuminate\Support\Str::limit(strip_tags((string) $asset->description), 120);
                            $detailPayload = [
                                'id' => $asset->id,
                                'name' => $asset->name,
                                'typeLabel' => $asset->typeLabel(),
                                'typeColor' => $asset->typeColor(),
                                'icon' => $assetTypeIcons[$asset->type] ?? 'fa-solid fa-location-dot',
                                'subcategory' => $asset->subcategory,
                                'description' => (string) $asset->description,
                                'address' => $asset->address,
                                'contactPerson' => $asset->contact_person,
                                'contactPhone' => $asset->contact_phone,
                                'latitude' => $asset->latitude,
                                'longitude' => $asset->longitude,
                                'mapUrl' => $asset->map_url,
                            ];
                        @endphp
                        <article class="section-card infographic-card infographic-card--asset infographic-card--asset-interactive"
                            role="button"
                            tabindex="0"
                            data-asset-detail='@json($detailPayload)'>
                            <div class="infographic-card__asset-icon" style="--type-color: {{ $asset->typeColor() }}">
                                <i class="{{ $assetTypeIcons[$asset->type] ?? 'fa-solid fa-location-dot' }}" aria-hidden="true"></i>
                            </div>
                            <h3 class="infographic-card__asset-title">{{ $asset->name }}</h3>
                            <span class="infographic-card__type" style="--type-color: {{ $asset->typeColor() }}">{{ $asset->typeLabel() }}</span>
                            <p>{{ $shortDesc ?: 'Deskripsi belum tersedia.' }}</p>
                        </article>
                    @endforeach
                </div>

                <div style="margin-top: 1rem;">
                    {{ $assets->links() }}
                </div>

                <div id="asset-detail-modal" class="asset-detail-modal" hidden>
                    <div class="asset-detail-modal__backdrop" data-close-asset-modal></div>
                    <div class="asset-detail-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="assetDetailTitle">
                        <button type="button" class="asset-detail-modal__close" data-close-asset-modal aria-label="Tutup detail">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                        <div class="asset-detail-modal__icon" id="assetDetailIconWrap">
                            <i id="assetDetailIcon" class="fa-solid fa-location-dot" aria-hidden="true"></i>
                        </div>
                        <h3 id="assetDetailTitle">Detail Aset</h3>
                        <span id="assetDetailType" class="asset-detail-modal__type">-</span>
                        <div class="asset-detail-modal__content">
                            <p id="assetDetailDescription">-</p>
                            <dl>
                                <div><dt>Subkategori</dt><dd id="assetDetailSubcategory">-</dd></div>
                                <div><dt>Alamat</dt><dd id="assetDetailAddress">-</dd></div>
                                <div><dt>Kontak</dt><dd id="assetDetailContact">-</dd></div>
                                <div><dt>Koordinat</dt><dd id="assetDetailCoords">-</dd></div>
                            </dl>
                            <div class="asset-detail-modal__actions">
                                <a id="assetDetailMapLink" href="#" target="_blank" rel="noopener">Buka Lokasi</a>
                                <a id="assetDetailRouteLink" href="#" target="_blank" rel="noopener">Rute Google Maps</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@elseif ($tab === 'kependudukan')
    <section class="section-wrap section-wrap--last">
        <div class="container-grid">
            @if (! $populationSummary['available'])
                <article class="section-card infographic-population-card">
                    <div class="section-head">
                        <h2>Ringkasan Penduduk</h2>
                    </div>
                    <p style="margin: 0; color: #6b7280;">Data penduduk belum tersedia untuk tahun yang dipilih.</p>
                </article>
            @else
                @php
                    $latestPopulation = $latestPopulation ?? $populations->first();
                    $comparisonRows = ($populationVisibleRows ?? collect())->values();
                    $previousPopulation = $comparisonRows->skip(1)->first();
                    $latestTotal = $latestPopulation?->total() ?? 0;
                    $previousTotal = $previousPopulation?->total() ?? 0;
                    $growth = $latestTotal - $previousTotal;
                    $growthPercent = $previousTotal > 0 ? ($growth / $previousTotal) * 100 : null;
                    $malePercent = $latestTotal > 0 ? (($latestPopulation?->male ?? 0) / $latestTotal) * 100 : 0;
                    $femalePercent = $latestTotal > 0 ? (($latestPopulation?->female ?? 0) / $latestTotal) * 100 : 0;
                @endphp

                <div class="population-kpi-grid">
                    <article class="section-card population-kpi-card">
                        <small>Total Penduduk</small>
                        <h3>{{ number_format($latestTotal, 0, ',', '.') }}</h3>
                        <p>Jiwa</p>
                    </article>
                    <article class="section-card population-kpi-card">
                        <small>Kepala Keluarga</small>
                        <h3>{{ number_format((int) ($latestPopulation?->households ?? 0), 0, ',', '.') }}</h3>
                        <p>KK</p>
                    </article>
                    <article class="section-card population-kpi-card">
                        <small>Laki-laki</small>
                        <h3>{{ number_format((int) ($latestPopulation?->male ?? 0), 0, ',', '.') }}</h3>
                        <p>{{ number_format($malePercent, 1, ',', '.') }}%</p>
                    </article>
                    <article class="section-card population-kpi-card">
                        <small>Perempuan</small>
                        <h3>{{ number_format((int) ($latestPopulation?->female ?? 0), 0, ',', '.') }}</h3>
                        <p>{{ number_format($femalePercent, 1, ',', '.') }}%</p>
                    </article>
                    <article class="section-card population-kpi-card">
                        <small>Rasio Jenis Kelamin</small>
                        <h3>{{ $populationSummary['gender_ratio'] === null ? 'Tidak tersedia' : number_format($populationSummary['gender_ratio'], 1, ',', '.') }}</h3>
                        <p>{{ $populationSummary['gender_ratio'] === null ? 'Perempuan bernilai 0' : 'laki-laki per 100 perempuan' }}</p>
                    </article>
                </div>

                <div class="population-layout">
                    <article class="section-card population-chart-card">
                        <div class="population-chart-card__head">
                            <h3>Tren Penduduk per Tahun</h3>
                            <small>Laki-laki dan Perempuan</small>
                        </div>
                        <div class="population-chart-card__canvas-wrap">
                            <canvas id="populationTrendChart"></canvas>
                        </div>
                    </article>

                    <div class="population-side-grid">
                        <article class="section-card population-chart-card">
                            <div class="population-chart-card__head">
                                <h3>Komposisi Jenis Kelamin</h3>
                                <small>Data {{ $latestPopulation?->year ?? '-' }}</small>
                            </div>
                            <div class="population-chart-card__canvas-wrap population-chart-card__canvas-wrap--sm">
                                <canvas id="populationGenderChart"></canvas>
                            </div>
                        </article>

                        <article class="section-card population-insight-card">
                            <h3>Ringkasan</h3>
                            <ul>
                                <li>
                                    <span>Perubahan Tahunan</span>
                                    <strong>{{ $growth >= 0 ? '+' : '' }}{{ number_format($growth, 0, ',', '.') }} Jiwa
                                        @if ($growthPercent !== null)
                                            ({{ $growthPercent >= 0 ? '+' : '' }}{{ number_format($growthPercent, 2, ',', '.') }}%)
                                        @endif
                                    </strong>
                                </li>
                                <li>
                                    <span>Perbandingan L/P</span>
                                    <strong>{{ number_format((float) ($latestPopulation?->male ?? 0), 0, ',', '.') }} : {{ number_format((float) ($latestPopulation?->female ?? 0), 0, ',', '.') }}</strong>
                                </li>
                                <li>
                                    <span>Rata-rata Anggota KK</span>
                                    <strong>
                                        @if (($latestPopulation?->households ?? 0) > 0)
                                            {{ number_format($latestTotal / (int) $latestPopulation->households, 2, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </strong>
                                </li>
                            </ul>
                        </article>
                    </div>
                </div>

            @endif

            @if (($populationQualityWarnings ?? []) !== [])
                <article class="section-card population-table-card">
                    <div class="population-chart-card__head"><h3>Perlu Verifikasi</h3><small>Perbedaan sumber tidak mengubah data yang ditampilkan.</small></div>
                    <ul class="population-category-card__empty">@foreach ($populationQualityWarnings as $warning)<li>{{ $warning }}</li>@endforeach</ul>
                </article>
            @endif

            @include('web.infographics.partials.population-gender-section', ['title' => 'Penduduk Menurut Dusun/Banjar dan Jenis Kelamin', 'labelColumn' => 'Dusun/Banjar', 'rows' => $populationDemographics['hamlet'], 'year' => $resolvedPopulationYear, 'emptyMessage' => 'Data penduduk menurut Dusun/Banjar belum tersedia untuk tahun '.($resolvedPopulationYear ?? 'yang dipilih').'.'])
            @include('web.infographics.partials.population-stat-section', ['title' => 'Penduduk Menurut Agama/Kepercayaan', 'labelColumn' => 'Agama/Kepercayaan', 'rows' => $populationStatsByCategory[\App\Models\VillagePopulationStat::CATEGORY_AGAMA], 'year' => $resolvedPopulationYear, 'emptyMessage' => 'Data agama/kepercayaan belum tersedia untuk tahun '.($resolvedPopulationYear ?? 'yang dipilih').'.'])
            @include('web.infographics.partials.population-gender-section', ['title' => 'Penduduk Menurut Kewarganegaraan dan Jenis Kelamin', 'labelColumn' => 'Kewarganegaraan', 'rows' => $populationDemographics['citizenship'], 'year' => $resolvedPopulationYear, 'emptyMessage' => 'Data penduduk menurut kewarganegaraan belum tersedia untuk tahun '.($resolvedPopulationYear ?? 'yang dipilih').'.'])
            @include('web.infographics.partials.population-stat-section', ['title' => 'Penduduk Menurut Pendidikan', 'labelColumn' => 'Pendidikan', 'rows' => $populationStatsByCategory[\App\Models\VillagePopulationStat::CATEGORY_PENDIDIKAN], 'year' => $resolvedPopulationYear, 'emptyMessage' => 'Data pendidikan belum tersedia untuk tahun '.($resolvedPopulationYear ?? 'yang dipilih').'.'])
            @include('web.infographics.partials.population-stat-section', ['title' => 'Penduduk Menurut Pekerjaan', 'labelColumn' => 'Pekerjaan', 'rows' => $populationStatsByCategory[\App\Models\VillagePopulationStat::CATEGORY_PEKERJAAN], 'year' => $resolvedPopulationYear, 'emptyMessage' => 'Data pekerjaan belum tersedia untuk tahun '.($resolvedPopulationYear ?? 'yang dipilih').'.'])
            @include('web.infographics.partials.population-stat-section', ['title' => 'Penduduk Menurut Kelompok Umur', 'labelColumn' => 'Kelompok Umur', 'rows' => $populationStatsByCategory[\App\Models\VillagePopulationStat::CATEGORY_UMUR], 'year' => $resolvedPopulationYear, 'emptyMessage' => 'Data kelompok umur belum tersedia untuk tahun '.($resolvedPopulationYear ?? 'yang dipilih').'.'])

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h3>Kepala Keluarga Menurut Jenis Kelamin</h3><small>Data {{ $resolvedPopulationYear ?? '-' }}</small></div>
                @if (! $householdHeadGender['available'])
                    <p class="population-category-card__empty">Data kepala keluarga menurut jenis kelamin belum tersedia untuk tahun {{ $resolvedPopulationYear ?? 'yang dipilih' }}.</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Laki-laki</th><th>Perempuan</th><th>Total</th></tr></thead><tbody><tr><td>{{ number_format($householdHeadGender['male'], 0, ',', '.') }}</td><td>{{ number_format($householdHeadGender['female'], 0, ',', '.') }}</td><td>{{ number_format($householdHeadGender['total'], 0, ',', '.') }}</td></tr></tbody></table></div>
                @endif
            </article>

            @include('web.infographics.partials.population-gender-section', ['title' => 'Penduduk Menurut Suku/Etnis', 'labelColumn' => 'Suku/Etnis', 'rows' => $populationDemographics['ethnicity'], 'year' => $resolvedPopulationYear, 'emptyMessage' => 'Data penduduk menurut suku/etnis belum tersedia untuk tahun '.($resolvedPopulationYear ?? 'yang dipilih').'.'])

            @if ($populations->isNotEmpty())
                <article class="section-card population-table-card">
                    <div class="population-chart-card__head">
                        <h3>Riwayat Data Penduduk</h3>
                        <small>Menampilkan {{ ($populationVisibleRows ?? collect())->count() }} tahun data</small>
                    </div>
                    <div class="population-table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tahun</th>
                                    <th>Laki-laki</th>
                                    <th>Perempuan</th>
                                    <th>Total</th>
                                    <th>Kepala Keluarga</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (($populationVisibleRows ?? $populations) as $item)
                                    <tr>
                                        <td>{{ $item->year }}</td>
                                        <td>{{ number_format((int) $item->male, 0, ',', '.') }}</td>
                                        <td>{{ number_format((int) $item->female, 0, ',', '.') }}</td>
                                        <td>{{ number_format($item->total(), 0, ',', '.') }}</td>
                                        <td>{{ number_format((int) $item->households, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>
            @endif
        </div>
    </section>
@elseif ($tab === 'geografi')
    <section class="section-wrap section-wrap--last">
        <div class="container-grid page-section-stack">
            <article class="section-card population-table-card">
                <div class="population-chart-card__head">
                    <h2>Ringkasan Wilayah</h2>
                    <small>Data master desa saat ini</small>
                </div>
                <div class="population-table-wrap">
                    <table>
                        <thead><tr><th>Indikator</th><th>Nilai</th></tr></thead>
                        <tbody>
                            <tr><td>Luas Wilayah</td><td>{{ $geographyData['area_km2'] === null ? 'Data luas wilayah belum tersedia.' : number_format($geographyData['area_km2'], 2, ',', '.').' km²' }}</td></tr>
                            <tr><td>Jumlah Dusun/Banjar Aktif</td><td>{{ $geographyData['hamlet_count'] === null ? 'Data Dusun/Banjar belum tersedia.' : number_format($geographyData['hamlet_count'], 0, ',', '.') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head">
                    <h2>Penggunaan Lahan</h2>
                    <small>{{ $geographyData['land_use_year'] === null ? 'Data penggunaan lahan saat ini' : 'Data penggunaan lahan tahun '.$geographyData['land_use_year'] }}</small>
                </div>
                @if ($geographyData['land_use_items']->isEmpty())
                    <p class="population-category-card__empty">Data penggunaan lahan belum tersedia.</p>
                @else
                    <div class="population-table-wrap">
                        <table>
                            <thead><tr><th>Jenis Penggunaan</th><th>Luas</th><th>Unit</th></tr></thead>
                            <tbody>
                                @foreach ($geographyData['land_use_items'] as $item)
                                    <tr><td>{{ $item->label }}</td><td>{{ number_format((float) $item->area_value, 2, ',', '.') }}</td><td>{{ $item->unit ?: '-' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Lokasi Desa</h2><small>Koordinat konfigurasi desa saat ini</small></div>
                @if ($geographyData['latitude'] === null || $geographyData['longitude'] === null)
                    <p class="population-category-card__empty">Koordinat desa belum tersedia.</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Koordinat</th></tr></thead><tbody><tr><td>{{ number_format($geographyData['latitude'], 7, ',', '.').', '.number_format($geographyData['longitude'], 7, ',', '.') }}</td></tr></tbody></table></div>
                @endif
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head">
                    <h2>Iklim &amp; Kondisi Geografis</h2>
                    <small>{{ $geographyData['climate_year'] === null ? 'Indikator umum saat ini' : 'Indikator tahunan '.$geographyData['climate_year'].' dan indikator umum' }}</small>
                </div>
                @if ($geographyData['climate_items']->isEmpty())
                    <p class="population-category-card__empty">Data iklim belum tersedia.</p>
                @else
                    <div class="infographic-grid">
                        @foreach ($geographyData['climate_items'] as $item)
                            <article class="section-card infographic-card">
                                <small>{{ $item->year === null ? 'Indikator umum' : 'Tahun '.$item->year }}</small>
                                <h3>{{ $item->title }}</h3>
                                <p>{{ $item->value }}{{ $item->unit ? ' '.$item->unit : '' }}</p>
                                @if ($item->source)
                                    <small>Sumber: {{ $item->source }}</small>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </article>
        </div>
    </section>
@elseif ($tab === 'infrastruktur')
    <section class="section-wrap section-wrap--last">
        <div class="container-grid page-section-stack">
            <article class="section-card population-table-card">
                <div class="population-chart-card__head">
                    <h2>Ringkasan Infrastruktur</h2>
                    <small>Data aset desa yang dipublikasikan</small>
                </div>
                <div class="population-kpi-grid">
                    @foreach ($infrastructureData as $section)
                        <article class="section-card population-kpi-card">
                            <small>{{ $section['label'] }}</small>
                            <h3>{{ number_format($section['count'], 0, ',', '.') }}</h3>
                            <p>Lokasi</p>
                        </article>
                    @endforeach
                </div>
            </article>

            @foreach ($infrastructureData as $section)
                <article class="section-card population-table-card">
                    <div class="population-chart-card__head"><h2>{{ $section['label'] }}</h2><small>{{ number_format($section['count'], 0, ',', '.') }} lokasi</small></div>
                    @if ($section['items']->isEmpty())
                        <p class="population-category-card__empty">{{ $section['empty_message'] }}</p>
                    @else
                        <div class="population-table-wrap">
                            <table>
                                <thead><tr><th>Nama</th><th>Subkategori</th><th>Alamat</th></tr></thead>
                                <tbody>
                                    @foreach ($section['items'] as $asset)
                                        <tr><td>{{ $asset->name }}</td><td>{{ $asset->subcategory ?: '-' }}</td><td>{{ $asset->address ?: '-' }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
@elseif ($tab === 'ekonomi')
    <section class="section-wrap section-wrap--last">
        <div class="container-grid page-section-stack">
            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Ringkasan Ekonomi</h2><small>Sarana ekonomi saat ini dan agregat tahunan</small></div>
                <div class="population-kpi-grid">
                    <article class="section-card population-kpi-card"><small>UMKM</small><h3>{{ number_format($economyData['umkm_count'], 0, ',', '.') }}</h3><p>Data master saat ini</p></article>
                    <article class="section-card population-kpi-card"><small>Pasar</small><h3>{{ number_format($economyData['market_count'], 0, ',', '.') }}</h3><p>Data master saat ini</p></article>
                    <article class="section-card population-kpi-card"><small>Total Sarana Ekonomi</small><h3>{{ number_format($economyData['facilities']->count(), 0, ',', '.') }}</h3><p>UMKM dan pasar</p></article>
                    <article class="section-card population-kpi-card"><small>Kategori JPS</small><h3>{{ number_format($economyData['jps_items']->count(), 0, ',', '.') }}</h3><p>{{ $economyData['resolved_year'] === null ? 'Tahun belum tersedia' : 'Data '.$economyData['resolved_year'] }}</p></article>
                    <article class="section-card population-kpi-card"><small>Total Unit Koperasi</small><h3>{{ number_format($economyData['cooperative_total'], 0, ',', '.') }}</h3><p>{{ $economyData['resolved_year'] === null ? 'Tahun belum tersedia' : 'Data '.$economyData['resolved_year'] }}</p></article>
                </div>
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Sarana/Lembaga Ekonomi</h2><small>Data master aset desa saat ini</small></div>
                @if ($economyData['facilities']->isEmpty())
                    <p class="population-category-card__empty">Data sarana ekonomi belum tersedia.</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Nama</th><th>Jenis</th><th>Alamat</th></tr></thead><tbody>@foreach ($economyData['facilities'] as $asset)<tr><td>{{ $asset->name }}</td><td>{{ $asset->typeLabel() }}</td><td>{{ $asset->address ?: '-' }}</td></tr>@endforeach</tbody></table></div>
                @endif
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Keluarga Penerima JPS Menurut Jenis</h2><small>{{ $economyData['resolved_year'] === null ? 'Tahun data belum tersedia' : 'Data JPS tahun '.$economyData['resolved_year'] }}</small></div>
                @if ($economyData['jps_items']->isEmpty())
                    <p class="population-category-card__empty">Data JPS belum tersedia{{ $economyData['resolved_year'] === null ? '.' : ' untuk tahun '.$economyData['resolved_year'].'.' }}</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Jenis Program</th><th>Jumlah Keluarga</th><th>Unit</th></tr></thead><tbody>@foreach ($economyData['jps_items'] as $item)<tr><td>{{ $item->title }}</td><td>{{ number_format((float) $item->value, 0, ',', '.') }}</td><td>{{ $item->unit }}</td></tr>@endforeach</tbody></table></div>
                @endif
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Koperasi Menurut Jenis</h2><small>{{ $economyData['resolved_year'] === null ? 'Tahun data belum tersedia' : 'Data koperasi tahun '.$economyData['resolved_year'] }}</small></div>
                @if ($economyData['cooperative_items']->isEmpty())
                    <p class="population-category-card__empty">Data koperasi belum tersedia{{ $economyData['resolved_year'] === null ? '.' : ' untuk tahun '.$economyData['resolved_year'].'.' }}</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Jenis Koperasi</th><th>Jumlah</th><th>Unit</th></tr></thead><tbody>@foreach ($economyData['cooperative_items'] as $item)<tr><td>{{ $item->title }}</td><td>{{ number_format((float) $item->value, 0, ',', '.') }}</td><td>{{ $item->unit }}</td></tr>@endforeach</tbody></table></div>
                @endif
            </article>
        </div>
    </section>
@elseif ($tab === 'pemerintahan')
    <section class="section-wrap section-wrap--last">
        <div class="container-grid page-section-stack">
            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Ringkasan Pemerintahan</h2><small>Perangkat dan produk hukum saat ini; APB Desa per tahun</small></div>
                <div class="population-kpi-grid">
                    <article class="section-card population-kpi-card"><small>Jumlah Perangkat Desa</small><h3>{{ number_format($governmentData['officials']->count(), 0, ',', '.') }}</h3><p>Data master saat ini</p></article>
                    <article class="section-card population-kpi-card"><small>Total Pendapatan APB Desa</small><h3>{{ $governmentData['apbdes_items']->isEmpty() ? 'Tidak tersedia' : 'Rp '.number_format($governmentData['apbdes_summary']['pendapatan'], 0, ',', '.') }}</h3><p>{{ $governmentData['apbdes_year'] === null ? 'Tahun belum tersedia' : 'Tahun '.$governmentData['apbdes_year'] }}</p></article>
                    <article class="section-card population-kpi-card"><small>Total Belanja APB Desa</small><h3>{{ $governmentData['apbdes_items']->isEmpty() ? 'Tidak tersedia' : 'Rp '.number_format($governmentData['apbdes_summary']['belanja'], 0, ',', '.') }}</h3><p>{{ $governmentData['apbdes_year'] === null ? 'Tahun belum tersedia' : 'Tahun '.$governmentData['apbdes_year'] }}</p></article>
                    <article class="section-card population-kpi-card"><small>Jumlah Produk Hukum</small><h3>{{ number_format($governmentData['regulations']->count(), 0, ',', '.') }}</h3><p>Peraturan yang dipublikasikan</p></article>
                </div>
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Perangkat Desa</h2><small>Data master yang dipublikasikan</small></div>
                @if ($governmentData['officials']->isEmpty())
                    <p class="population-category-card__empty">Data perangkat desa belum tersedia.</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Nama</th><th>Jabatan</th></tr></thead><tbody>@foreach ($governmentData['officials'] as $official)<tr><td>{{ $official->name }}</td><td>{{ $official->position }}</td></tr>@endforeach</tbody></table></div>
                @endif
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>APB Desa</h2><small>{{ $governmentData['apbdes_year'] === null ? 'Tahun data belum tersedia' : 'APB Desa Tahun '.$governmentData['apbdes_year'] }}</small></div>
                @if ($governmentData['apbdes_items']->isEmpty())
                    <p class="population-category-card__empty">Data APB Desa belum tersedia{{ $governmentData['apbdes_year'] === null ? '.' : ' untuk tahun '.$governmentData['apbdes_year'].'.' }}</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Komponen</th><th>Nilai</th></tr></thead><tbody><tr><td>Pendapatan</td><td>Rp {{ number_format($governmentData['apbdes_summary']['pendapatan'], 0, ',', '.') }}</td></tr><tr><td>Belanja</td><td>Rp {{ number_format($governmentData['apbdes_summary']['belanja'], 0, ',', '.') }}</td></tr><tr><td>Pembiayaan</td><td>Rp {{ number_format($governmentData['apbdes_summary']['pembiayaan'], 0, ',', '.') }}</td></tr><tr><td>Surplus/Defisit</td><td>Rp {{ number_format($governmentData['apbdes_summary']['pendapatan'] - $governmentData['apbdes_summary']['belanja'], 0, ',', '.') }}</td></tr></tbody></table></div>
                @endif
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Produk Hukum</h2><small>Peraturan yang dipublikasikan</small></div>
                @if ($governmentData['regulations']->isEmpty())
                    <p class="population-category-card__empty">Data produk hukum belum tersedia.</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Judul</th><th>Tanggal Publikasi</th></tr></thead><tbody>@foreach ($governmentData['regulations'] as $regulation)<tr><td>{{ $regulation->title }}</td><td>{{ $regulation->published_at?->translatedFormat('d M Y') ?? '-' }}</td></tr>@endforeach</tbody></table></div>
                @endif
            </article>
        </div>
    </section>
@elseif ($tab === 'kesehatan')
    <section class="section-wrap section-wrap--last">
        <div class="container-grid page-section-stack">
            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Ringkasan Kesehatan</h2><small>{{ $healthData['resolved_year'] === null ? 'Tahun data belum tersedia' : 'Data tahun '.$healthData['resolved_year'] }}</small></div>
                <div class="population-kpi-grid">
                    <article class="section-card population-kpi-card"><small>Tahun Data</small><h3>{{ $healthData['resolved_year'] ?? '-' }}</h3><p>Agregat tahunan</p></article>
                    <article class="section-card population-kpi-card"><small>Jenis Penyakit Tercatat</small><h3>{{ number_format($healthData['items']->count(), 0, ',', '.') }}</h3><p>Data yang dipublikasikan</p></article>
                    @if ($healthData['total_cases'] !== null)
                        <article class="section-card population-kpi-card"><small>Total Kasus Tercatat</small><h3>{{ number_format($healthData['total_cases'], 0, ',', '.') }}</h3><p>Seluruh baris menggunakan unit kasus</p></article>
                    @endif
                </div>
            </article>

            <article class="section-card population-table-card">
                <div class="population-chart-card__head"><h2>Jenis Penyakit dan Jumlah Kasus</h2><small>{{ $healthData['resolved_year'] === null ? 'Data penyakit belum tersedia' : 'Data penyakit tahun '.$healthData['resolved_year'] }}</small></div>
                @if ($healthData['items']->isEmpty())
                    <p class="population-category-card__empty">Data penyakit belum tersedia{{ $healthData['resolved_year'] === null ? '.' : ' untuk tahun '.$healthData['resolved_year'].'.' }}</p>
                @else
                    <div class="population-table-wrap"><table><thead><tr><th>Jenis Penyakit</th><th>Jumlah</th><th>Unit</th></tr></thead><tbody>@foreach ($healthData['items'] as $item)<tr><td>{{ $item['title'] }}</td><td>{{ number_format($item['value'], 0, ',', '.') }}</td><td>{{ $item['unit'] }}</td></tr>@endforeach</tbody></table></div>
                @endif
            </article>
        </div>
    </section>
@elseif ($tab === 'sdgs')
    <style>
        .sdgs-goal-grid { display: grid; gap: .75rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sdgs-goal-card { border-top: 4px solid var(--sdgs-color); min-height: 164px; }
        .sdgs-goal-number { align-items: center; background: var(--sdgs-color); border-radius: 999px; color: #fff; display: inline-flex; font-size: .78rem; font-weight: 800; height: 2rem; justify-content: center; width: 2rem; }
        .sdgs-goal-score { color: #0c3f7f; font-size: 1.35rem; font-weight: 800; margin: .8rem 0 .35rem; }
        .sdgs-chart-scroll { overflow-x: auto; }
        .sdgs-chart-stage { height: 360px; min-width: 760px; position: relative; }
        @media (min-width: 720px) { .sdgs-goal-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (min-width: 1100px) { .sdgs-goal-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
    </style>
    <section class="section-wrap section-wrap--last">
        <div class="container-grid page-section-stack">
            @if ($sdgsData['overall_score'] === null)
                <article class="section-card population-table-card">
                    <h2>Skor SDGs Desa</h2>
                    <p class="population-category-card__empty">Data SDGs Desa belum tersedia{{ $sdgsData['resolved_year'] === null ? '.' : ' untuk tahun '.$sdgsData['resolved_year'].'.' }}</p>
                </article>
            @else
                <article class="section-card population-table-card">
                    <div class="population-chart-card__head"><h2>Skor SDGs Desa</h2><small>Snapshot skor yang dipublikasikan</small></div>
                    <div class="population-kpi-grid">
                        <article class="section-card population-kpi-card"><small>Skor SDGs Desa</small><h3>{{ number_format($sdgsData['overall_score'], 2, ',', '.') }}</h3><p>Skor SDGs Desa</p></article>
                        <article class="section-card population-kpi-card"><small>Tahun Data</small><h3>{{ $sdgsData['resolved_year'] }}</h3><p>Snapshot tahunan</p></article>
                        <article class="section-card population-kpi-card"><small>Goal Tersedia</small><h3>{{ $sdgsData['goals']->where('available', true)->count() }} / 18</h3><p>Skor Goal yang dipublikasikan</p></article>
                    </div>
                    @if ($sdgsData['score_mode'] === \App\Models\VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT)
                        <p style="margin: 1rem 0 0; color: #4b5563;"><strong>Sumber Resmi:</strong> {{ $sdgsData['authority'] }}</p>
                        @if ($sdgsData['official_reference'])<p style="margin: .35rem 0 0; color: #4b5563;"><strong>Referensi Resmi:</strong> {{ $sdgsData['official_reference'] }}</p>@endif
                    @elseif ($sdgsData['score_mode'] === \App\Models\VillageSdgsScore::SCORE_MODE_CALCULATED)
                        <p style="margin: 1rem 0 0; color: #4b5563;">Hasil Perhitungan Data Desa</p>
                    @elseif ($sdgsData['source'])
                        <p style="margin: 1rem 0 0; color: #4b5563;">Sumber data tercatat: {{ $sdgsData['source'] }}</p>
                    @endif
                </article>

                <article class="section-card population-table-card">
                    <div class="population-chart-card__head"><h2>18 Goals SDGs Desa</h2><small>Data Tahun {{ $sdgsData['resolved_year'] }}</small></div>
                    <div class="sdgs-goal-grid">
                        @foreach ($sdgsData['goals'] as $goal)
                            <article class="section-card sdgs-goal-card" style="--sdgs-color: {{ $goal['color'] }};">
                                <span class="sdgs-goal-number">G{{ $goal['number'] }}</span>
                                <h3 style="font-size: .92rem; margin: .65rem 0 0;">{{ $goal['name'] }}</h3>
                                <p class="sdgs-goal-score">{{ $goal['available'] ? number_format($goal['score'], 2, ',', '.') : 'Belum tersedia' }}</p>
                            </article>
                        @endforeach
                    </div>
                </article>

                @if ($sdgsData['goals']->where('available', true)->isNotEmpty())
                    <article class="section-card population-table-card">
                        <div class="population-chart-card__head"><h2>Skor 18 Goals SDGs Desa</h2><small>Visualisasi data skor 18 Goals SDGs Desa</small></div>
                        <div class="sdgs-chart-scroll"><div class="sdgs-chart-stage"><canvas id="sdgsGoalsChart" aria-label="Grafik bar skor 18 Goals SDGs Desa" role="img"></canvas></div></div>
                    </article>
                @endif
            @endif
        </div>
    </section>
@else
    <section class="section-wrap section-wrap--last">
        <div class="container-grid">
            <article class="section-card" style="padding: 1rem;">
                <h2>{{ $tabs[$tab]['label'] }}</h2>
                <p style="margin: .5rem 0 0; color: #6b7280;">Informasi {{ $tabs[$tab]['label'] }} sedang disiapkan berdasarkan data desa yang telah diverifikasi.</p>
            </article>
        </div>
    </section>
@endif

@if ($tab === 'aset')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
    <script>
        (function () {
            const mapEl = document.getElementById('asset-map');
            if (!mapEl || typeof L === 'undefined') return;

            const items = @json($assetMapItems);
            const typeOptions = @json($typeOptions);
            const fallbackLat = {{ $village?->latitude ?? -2.548926 }};
            const fallbackLng = {{ $village?->longitude ?? 118.0148634 }};
            const villageBoundary = @json($village?->boundary_geojson);
            const hasItems = Array.isArray(items) && items.length > 0;

            const map = L.map('asset-map').setView(
                hasItems ? [items[0].latitude, items[0].longitude] : [fallbackLat, fallbackLng],
                hasItems ? 13 : 12
            );

            const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            const cartoLightLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
            });
            const topoLayer = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                maxZoom: 17,
                attribution: '&copy; OpenStreetMap contributors, SRTM | OpenTopoMap',
            });

            const makeLayerGroup = () => typeof L.markerClusterGroup === 'function'
                ? L.markerClusterGroup({
                    showCoverageOnHover: false,
                    spiderfyOnMaxZoom: true,
                    disableClusteringAtZoom: 16,
                })
                : L.layerGroup();
            const allAssetsLayer = makeLayerGroup();
            const byTypeLayers = {};
            const markerById = new Map();
            const itemById = new Map();
            const typeKeys = Object.keys(typeOptions || {});
            const typeFaIcon = {
                aset_desa: 'fa-solid fa-landmark',
                umkm: 'fa-solid fa-store',
                fasilitas_umum: 'fa-solid fa-building',
                pasar: 'fa-solid fa-shop',
                pendidikan: 'fa-solid fa-school',
                kesehatan: 'fa-solid fa-hospital',
                lainnya: 'fa-solid fa-location-dot',
            };
            const typeCount = {};
            typeKeys.forEach((key) => {
                typeCount[key] = 0;
            });

            Object.keys(typeOptions || {}).forEach((typeKey) => {
                byTypeLayers[typeKey] = makeLayerGroup();
            });

            const bounds = [];

            if (villageBoundary && typeof villageBoundary === 'object') {
                try {
                    const boundaryStyle = {
                        color: '#1d4ed8',
                        weight: 3,
                        opacity: 1,
                        dashArray: '14 10',
                        dashOffset: '0',
                        lineCap: 'round',
                        lineJoin: 'round',
                        fillColor: '#1d4ed8',
                        fillOpacity: 0.04,
                        className: 'village-boundary-stroke',
                    };

                    const boundaryLayer = L.geoJSON(villageBoundary, {
                        style: () => boundaryStyle,
                    }).addTo(map);
                    boundaryLayer.eachLayer((layer) => {
                        if (layer && typeof layer.setStyle === 'function') {
                            layer.setStyle(boundaryStyle);
                        }
                    });
                    if (typeof boundaryLayer.bringToFront === 'function') {
                        boundaryLayer.bringToFront();
                    }

                    const boundaryBounds = boundaryLayer.getBounds();
                    if (boundaryBounds && boundaryBounds.isValid()) {
                        map.fitBounds(boundaryBounds, { padding: [18, 18] });
                    }
                } catch (error) {
                    // Ignore invalid boundary payload and continue with marker bounds.
                }
            }

            items.forEach((item) => {
                if (!item.latitude || !item.longitude) return;
                itemById.set(item.id, item);
                if (item.type && typeof typeCount[item.type] === 'number') {
                    typeCount[item.type] += 1;
                }

                const iconClass = typeFaIcon[item.type] || 'fa-solid fa-location-dot';
                const iconHtml = `<span class="asset-marker__icon asset-marker__icon--fa"><i class="${iconClass}" aria-hidden="true"></i></span>`;

                const markerIcon = L.divIcon({
                    className: 'asset-marker-badge-wrap',
                    html: `
                        <div class="asset-marker-badge" style="--asset-color:${item.color || '#1d4ed8'}">
                            <div class="asset-marker-badge__pin">
                                <span class="asset-marker-badge__glyph">${iconHtml}</span>
                            </div>
                            <div class="asset-marker-badge__label">${item.name || '-'}</div>
                        </div>
                    `,
                    iconSize: [232, 44],
                    iconAnchor: [16, 38],
                    popupAnchor: [0, -34],
                });

                const googleRoute = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(item.latitude + ',' + item.longitude)}`;
                const popupHtml = `
                    <article class="asset-map-popup">
                        <h3>${item.name}</h3>
                        <small style="background:${item.color || '#1d4ed8'}">${item.type_label || '-'}</small>
                        ${item.subcategory ? `<p>${item.subcategory}</p>` : ''}
                        ${item.address ? `<p>${item.address}</p>` : ''}
                        ${item.description ? `<p>${item.description}</p>` : ''}
                        <div class="asset-map-popup__actions">
                            <a href="${item.map_url || googleRoute}" target="_blank" rel="noopener">Lihat Lokasi</a>
                            <a href="${googleRoute}" target="_blank" rel="noopener">Buka Rute</a>
                        </div>
                    </article>
                `;
                const baseMarker = L.marker([item.latitude, item.longitude], { icon: markerIcon });
                baseMarker.bindPopup(popupHtml, { maxWidth: 290 });
                allAssetsLayer.addLayer(baseMarker);
                markerById.set(item.id, baseMarker);
                if (item.type && byTypeLayers[item.type]) {
                    const typedMarker = L.marker([item.latitude, item.longitude], { icon: markerIcon });
                    typedMarker.bindPopup(popupHtml, { maxWidth: 290 });
                    byTypeLayers[item.type].addLayer(typedMarker);
                }
                bounds.push([item.latitude, item.longitude]);
            });

            map.addLayer(allAssetsLayer);

            const baseMaps = {
                'Peta Standar': osmLayer,
                'Peta Terang': cartoLightLayer,
                'Topografi': topoLayer,
            };

            const overlayMaps = {
                'Semua Aset': allAssetsLayer,
            };
            Object.entries(typeOptions || {}).forEach(([key, option]) => {
                if (!byTypeLayers[key]) return;
                const label = `<span style="display:inline-flex;align-items:center;gap:.35rem;"><i style="width:9px;height:9px;border-radius:999px;display:inline-block;background:${option.color}"></i>${option.label}</span>`;
                overlayMaps[label] = byTypeLayers[key];
            });

            L.control.layers(baseMaps, overlayMaps, {
                collapsed: true,
                position: 'topright',
            }).addTo(map);

            const typedLayers = Object.values(byTypeLayers);
            const sideTotalEl = document.getElementById('asset-map-total');
            const searchInputEl = document.getElementById('asset-map-search');
            const searchResultsEl = document.getElementById('asset-map-search-results');
            const searchClearEl = document.getElementById('asset-map-search-clear');
            const legendTypeEls = new Map(typeKeys.map((key) => [key, document.querySelector(`[data-asset-legend-type="${key}"]`)]));
            const legendCountEls = new Map(typeKeys.map((key) => [key, document.getElementById(`asset-map-count-${key}`)]));

            const normalizeText = (value) => String(value || '').toLowerCase().trim();
            const getActiveTypes = () => {
                if (map.hasLayer(allAssetsLayer)) {
                    return typeKeys;
                }
                const active = typeKeys.filter((key) => byTypeLayers[key] && map.hasLayer(byTypeLayers[key]));
                return active.length ? active : typeKeys;
            };
            const updateSidePanel = () => {
                if (!sideTotalEl) return;
                const activeTypes = getActiveTypes();
                const activeSet = new Set(activeTypes);
                const total = activeTypes.reduce((sum, key) => sum + (typeCount[key] || 0), 0);
                sideTotalEl.textContent = String(total);

                typeKeys.forEach((key) => {
                    const countEl = legendCountEls.get(key);
                    const legendEl = legendTypeEls.get(key);
                    if (countEl) {
                        countEl.textContent = String(typeCount[key] || 0);
                    }
                    if (legendEl) {
                        legendEl.classList.toggle('is-muted', !activeSet.has(key));
                    }
                });
            };

            const focusAsset = (id) => {
                const marker = markerById.get(id);
                const item = itemById.get(id);
                if (!marker || !item) return;

                typedLayers.forEach((layer) => {
                    if (map.hasLayer(layer)) map.removeLayer(layer);
                });
                if (!map.hasLayer(allAssetsLayer)) {
                    map.addLayer(allAssetsLayer);
                }
                updateSidePanel();

                map.setView([item.latitude, item.longitude], 17, { animate: true });
                if (typeof allAssetsLayer.zoomToShowLayer === 'function') {
                    allAssetsLayer.zoomToShowLayer(marker, () => marker.openPopup());
                } else {
                    marker.openPopup();
                }
            };

            const renderSearchResults = (query) => {
                if (!searchResultsEl) return;
                const keyword = normalizeText(query);
                if (!keyword) {
                    searchResultsEl.hidden = true;
                    searchResultsEl.innerHTML = '';
                    return;
                }

                const matches = items
                    .filter((item) => {
                        const combined = normalizeText([item.name, item.address, item.subcategory, item.type_label].join(' '));
                        return combined.includes(keyword);
                    })
                    .slice(0, 8);

                if (!matches.length) {
                    searchResultsEl.hidden = false;
                    searchResultsEl.innerHTML = '<div class="map-search-results__empty">Data tidak ditemukan.</div>';
                    return;
                }

                searchResultsEl.hidden = false;
                searchResultsEl.innerHTML = matches.map((item) => `
                    <button type="button" class="map-search-results__item" data-id="${item.id}">
                        <span>${item.name}</span>
                        <small>${item.address || (item.type_label || '-')}</small>
                    </button>
                `).join('');
            };

            map.on('overlayadd', (event) => {
                if (event.layer === allAssetsLayer) {
                    typedLayers.forEach((layer) => {
                        if (map.hasLayer(layer)) map.removeLayer(layer);
                    });
                    updateSidePanel();
                    return;
                }

                if (typedLayers.includes(event.layer) && map.hasLayer(allAssetsLayer)) {
                    map.removeLayer(allAssetsLayer);
                }
                updateSidePanel();
            });

            map.on('overlayremove', (event) => {
                if (event.layer === allAssetsLayer) return;
                const hasTypedActive = typedLayers.some((layer) => map.hasLayer(layer));
                if (!hasTypedActive && !map.hasLayer(allAssetsLayer)) {
                    map.addLayer(allAssetsLayer);
                }
                updateSidePanel();
            });

            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [22, 22] });
            }

            if (searchInputEl && searchResultsEl) {
                searchInputEl.addEventListener('input', (event) => {
                    renderSearchResults(event.target.value);
                });
                searchInputEl.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    const keyword = normalizeText(searchInputEl.value);
                    if (!keyword) return;
                    const first = items.find((item) => normalizeText([item.name, item.address, item.subcategory, item.type_label].join(' ')).includes(keyword));
                    if (first) {
                        focusAsset(first.id);
                        searchResultsEl.hidden = true;
                    }
                });
                searchResultsEl.addEventListener('click', (event) => {
                    const target = event.target.closest('[data-id]');
                    if (!target) return;
                    const id = Number(target.getAttribute('data-id'));
                    focusAsset(id);
                    searchResultsEl.hidden = true;
                });
            }

            if (searchClearEl && searchInputEl && searchResultsEl) {
                searchClearEl.addEventListener('click', () => {
                    searchInputEl.value = '';
                    searchResultsEl.hidden = true;
                    searchResultsEl.innerHTML = '';
                });
            }

            updateSidePanel();
        })();
    </script>
@endif

@if ($tab === 'kependudukan')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
@endif

@if ($tab === 'aset')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
@endif

@if ($tab === 'kependudukan' && $populationChartItems->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const trendCanvas = document.getElementById('populationTrendChart');
            const genderCanvas = document.getElementById('populationGenderChart');
            if ((!trendCanvas && !genderCanvas) || typeof Chart === 'undefined') return;

            const rows = (@json($populationChartItems) || []).slice().sort((a, b) => Number(a.year) - Number(b.year));
            const labels = rows.map((row) => row.year);
            const male = rows.map((row) => row.male);
            const female = rows.map((row) => row.female);
            const latest = rows[rows.length - 1] || { male: 0, female: 0 };
            const categoryRows = @json($populationStatsByCategory);
            const categoryMeta = @json(\App\Models\VillagePopulationStat::categoryOptions());

            if (trendCanvas) {
                new Chart(trendCanvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            { label: 'Laki-laki', data: male, borderColor: '#1b63bf', backgroundColor: 'rgba(27,99,191,.14)', tension: .3, fill: true },
                            { label: 'Perempuan', data: female, borderColor: '#ec4899', backgroundColor: 'rgba(236,72,153,.1)', tension: .3, fill: true },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } },
                    }
                });
            }

            if (genderCanvas) {
                new Chart(genderCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Laki-laki', 'Perempuan'],
                        datasets: [{
                            data: [latest.male || 0, latest.female || 0],
                            backgroundColor: ['#1b63bf', '#ec4899'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: { legend: { position: 'bottom' } },
                    },
                });
            }

            Object.entries(categoryRows || {}).forEach(([key, rows]) => {
                const canvasId = `populationCategoryChart${key.replace(/(^|_)([a-z])/g, (_, __, chr) => chr.toUpperCase())}`;
                const canvas = document.getElementById(canvasId);
                if (!canvas || !Array.isArray(rows) || !rows.length) return;

                const labels = rows.map((row) => row.label);
                const values = rows.map((row) => Number(row.value || 0));
                const color = (categoryMeta[key] && categoryMeta[key].color) ? categoryMeta[key].color : '#0c3f7f';
                const bgColor = `${color}33`;

                new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            data: values,
                            backgroundColor: bgColor,
                            borderColor: color,
                            borderWidth: 1.2,
                            borderRadius: 6,
                            maxBarThickness: 18,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                        },
                        scales: {
                            x: {
                                ticks: { display: false },
                                grid: { display: false },
                            },
                            y: {
                                ticks: { display: false },
                                grid: { color: '#e9eff9' },
                                beginAtZero: true,
                            },
                        },
                    },
                });
            });
        })();
    </script>
@endif

@if ($tab === 'sdgs' && $sdgsData['goals']->where('available', true)->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (() => {
            const canvas = document.getElementById('sdgsGoalsChart');
            const goals = (@json($sdgsData['goals']) || []).filter((goal) => goal.available);
            if (!canvas || !goals.length || typeof Chart === 'undefined') return;

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: goals.map((goal) => `G${goal.number}`),
                    datasets: [{
                        data: goals.map((goal) => goal.score),
                        backgroundColor: goals.map((goal) => goal.color),
                        borderRadius: 5,
                        maxBarThickness: 34,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: (context) => `${goals[context.dataIndex].name}: ${Number(context.raw).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` } },
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, grid: { color: '#e9eff9' } },
                    },
                },
            });
        })();
    </script>
@endif

@if ($tab === 'aset')
    <script>
        (function () {
            const modal = document.getElementById('asset-detail-modal');
            if (!modal) return;

            const closeTargets = modal.querySelectorAll('[data-close-asset-modal]');
            const titleEl = document.getElementById('assetDetailTitle');
            const typeEl = document.getElementById('assetDetailType');
            const descEl = document.getElementById('assetDetailDescription');
            const subcategoryEl = document.getElementById('assetDetailSubcategory');
            const addressEl = document.getElementById('assetDetailAddress');
            const contactEl = document.getElementById('assetDetailContact');
            const coordsEl = document.getElementById('assetDetailCoords');
            const mapLinkEl = document.getElementById('assetDetailMapLink');
            const routeLinkEl = document.getElementById('assetDetailRouteLink');
            const iconWrapEl = document.getElementById('assetDetailIconWrap');
            const iconEl = document.getElementById('assetDetailIcon');

            const cards = document.querySelectorAll('.infographic-card--asset-interactive');
            const escapeText = (value) => String(value || '').trim() || '-';

            const closeModal = () => {
                modal.setAttribute('hidden', 'hidden');
                document.body.classList.remove('is-modal-open');
            };

            const openModal = (payload) => {
                titleEl.textContent = escapeText(payload.name);
                typeEl.textContent = escapeText(payload.typeLabel);
                typeEl.style.background = payload.typeColor || '#0c3f7f';
                descEl.textContent = escapeText(payload.description);
                subcategoryEl.textContent = escapeText(payload.subcategory);
                addressEl.textContent = escapeText(payload.address);
                contactEl.textContent = [payload.contactPerson, payload.contactPhone].filter(Boolean).join(' - ') || '-';

                const lat = payload.latitude;
                const lng = payload.longitude;
                const hasCoords = lat !== null && lat !== undefined && lng !== null && lng !== undefined;
                coordsEl.textContent = hasCoords ? `${lat}, ${lng}` : '-';

                iconWrapEl.style.background = payload.typeColor || '#0c3f7f';
                iconEl.className = payload.icon || 'fa-solid fa-location-dot';
                iconEl.classList.add('fa-solid');

                const routeUrl = hasCoords
                    ? `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(lat + ',' + lng)}`
                    : '#';
                mapLinkEl.href = payload.mapUrl || routeUrl;
                routeLinkEl.href = routeUrl;

                modal.removeAttribute('hidden');
                document.body.classList.add('is-modal-open');
            };

            cards.forEach((card) => {
                const show = () => {
                    const raw = card.getAttribute('data-asset-detail');
                    if (!raw) return;
                    try {
                        openModal(JSON.parse(raw));
                    } catch (_) {}
                };
                card.addEventListener('click', show);
                card.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        show();
                    }
                });
            });

            closeTargets.forEach((el) => el.addEventListener('click', closeModal));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.hasAttribute('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>
@endif
@endsection
