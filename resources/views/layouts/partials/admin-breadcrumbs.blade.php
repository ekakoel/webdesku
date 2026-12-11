@php
    use Illuminate\Support\Str;

    $routeName = (string) optional(request()->route())->getName();

    if (!Str::startsWith($routeName, 'admin.')) {
        return;
    }

    $routeCore = Str::after($routeName, 'admin.');
    $segments = explode('.', $routeCore);
    $resourceKey = $segments[0] ?? 'dashboard';
    $action = $segments[1] ?? 'index';
    $extra = $segments[2] ?? null;

    $resourceLabels = [
        'dashboard' => 'Dashboard Admin',
        'news' => 'Berita',
        'agendas' => 'Agenda',
        'announcements' => 'Pengumuman',
        'regulations' => 'Peraturan Desa',
        'services' => 'Layanan Desa',
        'service-requests' => 'Pengajuan Layanan',
        'complaints' => 'Pengaduan Masyarakat',
        'galleries' => 'Galeri',
        'village-assets' => 'Aset & Infrastruktur Desa',
        'village-populations' => 'Data Penduduk',
        'village-population-stats' => 'Statistik Penduduk',
        'village-population-demographics' => 'Demografi Penduduk',
        'village-hamlets' => 'Banjar / Dusun',
        'village-household-welfares' => 'Data Kesejahteraan (Desil)',
        'village-sdgs-scores' => 'Skor SDGs Desa',
        'village-transparency-items' => 'Transparansi Desa',
        'village-transparency-documents' => 'Dokumen Transparansi',
        'village-apbdes-items' => 'APBDes',
        'village-apbdes-documents' => 'Dokumen/Laporan APBDes',
        'village-infographic-items' => 'Indikator Data Desa',
        'profile-pages' => 'Halaman Profil Desa',
        'sliders' => 'Slider Beranda',
        'head-messages' => 'Sambutan Kepala Desa',
        'officials' => 'Aparatur Desa',
        'village-settings' => 'Pengaturan Desa',
        'village-map' => 'Peta Desa',
        'village-land-use-areas' => 'Luas Wilayah',
        'data-lineage' => 'Data Lineage & Governance',
        'related-links' => 'Daftar Tautan',
        'users' => 'Manajemen User',
    ];

    $groupLabels = [
        'news' => 'Konten Website',
        'agendas' => 'Konten Website',
        'announcements' => 'Konten Website',
        'regulations' => 'Konten Website',
        'galleries' => 'Konten Website',
        'sliders' => 'Konten Website',
        'services' => 'Layanan Desa',
        'service-requests' => 'Layanan Desa',
        'complaints' => 'Layanan Desa',
        'village-assets' => 'Data Desa',
        'village-populations' => 'Data Desa',
        'village-population-stats' => 'Data Desa',
        'village-population-demographics' => 'Data Desa',
        'village-hamlets' => 'Data Desa',
        'village-household-welfares' => 'Data Desa',
        'village-sdgs-scores' => 'Data Desa',
        'village-transparency-items' => 'Data Desa',
        'village-transparency-documents' => 'Data Desa',
        'village-apbdes-items' => 'Data Desa',
        'village-apbdes-documents' => 'Data Desa',
        'village-infographic-items' => 'Data Desa',
        'officials' => 'Data Desa',
        'village-map' => 'Data Desa',
        'village-land-use-areas' => 'Data Desa',
        'village-settings' => 'Profil Desa',
        'head-messages' => 'Profil Desa',
        'profile-pages' => 'Profil Desa',
        'data-lineage' => 'Tata Kelola',
        'related-links' => 'Tautan Terkait',
        'users' => 'Tata Kelola',
    ];

    $resourceRoutes = [
        'dashboard' => 'admin.dashboard',
        'news' => 'admin.news.index',
        'agendas' => 'admin.agendas.index',
        'announcements' => 'admin.announcements.index',
        'regulations' => 'admin.regulations.index',
        'services' => 'admin.services.index',
        'service-requests' => 'admin.service-requests.index',
        'complaints' => 'admin.complaints.index',
        'galleries' => 'admin.galleries.index',
        'village-assets' => 'admin.village-assets.index',
        'village-populations' => 'admin.village-populations.index',
        'village-population-stats' => 'admin.village-population-stats.index',
        'village-population-demographics' => 'admin.village-population-demographics.index',
        'village-hamlets' => 'admin.village-hamlets.index',
        'village-household-welfares' => 'admin.village-household-welfares.index',
        'village-sdgs-scores' => 'admin.village-sdgs-scores.index',
        'village-transparency-items' => 'admin.village-transparency-items.index',
        'village-transparency-documents' => 'admin.village-transparency-documents.index',
        'village-apbdes-items' => 'admin.village-apbdes-items.index',
        'village-apbdes-documents' => 'admin.village-apbdes-documents.index',
        'village-infographic-items' => 'admin.village-infographic-items.index',
        'profile-pages' => 'admin.profile-pages.index',
        'sliders' => 'admin.sliders.index',
        'head-messages' => 'admin.head-messages.index',
        'officials' => 'admin.officials.index',
        'village-settings' => 'admin.village-settings.edit',
        'village-map' => 'admin.village-map.edit',
        'village-land-use-areas' => 'admin.village-land-use-areas.index',
        'data-lineage' => 'admin.data-lineage.index',
        'related-links' => 'admin.related-links.index',
        'users' => 'admin.users.index',
    ];

    $actionLabels = [
        'index' => 'Daftar',
        'create' => 'Tambah',
        'edit' => 'Ubah',
        'show' => 'Detail',
        'export' => 'Export',
        'import-big' => 'Import BIG',
        'resolve-map-link' => 'Resolve Link Map',
    ];

    $resourceLabel = $resourceLabels[$resourceKey] ?? Str::headline(str_replace('-', ' ', $resourceKey));
    $groupLabel = $groupLabels[$resourceKey] ?? null;
    $resourceRoute = $resourceRoutes[$resourceKey] ?? null;
    $resourceUrl = $resourceRoute && Route::has($resourceRoute) ? route($resourceRoute) : null;

    $currentLabel = null;
    if ($resourceKey === 'dashboard') {
        $currentLabel = null;
    } elseif ($action !== 'index') {
        $actionLabel = $actionLabels[$action] ?? Str::headline(str_replace('-', ' ', $action));
        if ($action === 'export' && $extra) {
            $currentLabel = $actionLabel.' '.Str::upper($extra);
        } else {
            $currentLabel = $actionLabel;
        }
    }

    $isResourceCurrent = $resourceKey !== 'dashboard' && $currentLabel === null;
@endphp

<nav class="admin-breadcrumb" aria-label="Breadcrumb">
    <ol class="admin-breadcrumb__list">
        <li>
            <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
        </li>

        @if ($groupLabel && $resourceKey !== 'dashboard')
            <li class="admin-breadcrumb__sep" aria-hidden="true">/</li>
            <li class="admin-breadcrumb__group">{{ $groupLabel }}</li>
        @endif

        @if ($resourceKey !== 'dashboard')
            <li class="admin-breadcrumb__sep" aria-hidden="true">/</li>
            <li @class(['admin-breadcrumb__current' => $isResourceCurrent])>
                @if ($isResourceCurrent || !$resourceUrl)
                    <span>{{ $resourceLabel }}</span>
                @else
                    <a href="{{ $resourceUrl }}">{{ $resourceLabel }}</a>
                @endif
            </li>
        @endif

        @if ($currentLabel)
            <li class="admin-breadcrumb__sep" aria-hidden="true">/</li>
            <li class="admin-breadcrumb__current">
                <span>{{ $currentLabel }}</span>
            </li>
        @endif
    </ol>
</nav>
