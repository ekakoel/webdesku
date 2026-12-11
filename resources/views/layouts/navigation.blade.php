@php
    $moduleManager = \App\Support\ModuleManager::class;
    $servicesModuleEnabled = $moduleManager::isEnabled('services');
    $newsModuleEnabled = $moduleManager::isEnabled('news');
    $agendaModuleEnabled = $moduleManager::isEnabled('agendas');
    $announcementModuleEnabled = $moduleManager::isEnabled('announcements');
    $regulationsModuleEnabled = $moduleManager::isEnabled('regulations');
    $galleryModuleEnabled = $moduleManager::isEnabled('galleries');
    $infographicsModuleEnabled = $moduleManager::isEnabled('infographics');
    $transparencyModuleEnabled = $moduleManager::isEnabled('transparency');
    $profileModuleEnabled = $moduleManager::isEnabled('profile');
    $complaintsModuleEnabled = $moduleManager::isEnabled('complaints');
    $desilModuleEnabled = $moduleManager::isEnabled('desil');

    $adminMenuGroups = [
        ['label' => 'Konten Website', 'width' => 'w-64', 'sections' => [['items' => [
            ...($newsModuleEnabled ? [['route' => 'admin.news.index', 'active' => 'admin.news.*', 'label' => 'Berita']] : []),
            ...($agendaModuleEnabled ? [['route' => 'admin.agendas.index', 'active' => 'admin.agendas.*', 'label' => 'Agenda']] : []),
            ...($announcementModuleEnabled ? [['route' => 'admin.announcements.index', 'active' => 'admin.announcements.*', 'label' => 'Pengumuman']] : []),
            ...($regulationsModuleEnabled ? [['route' => 'admin.regulations.index', 'active' => 'admin.regulations.*', 'label' => 'Peraturan Desa']] : []),
            ...($galleryModuleEnabled ? [['route' => 'admin.galleries.index', 'active' => 'admin.galleries.*', 'label' => 'Galeri']] : []),
            ['route' => 'admin.sliders.index', 'active' => 'admin.sliders.*', 'label' => 'Slider Beranda'],
        ]]]],
        ['label' => 'Layanan Desa', 'width' => 'w-64', 'sections' => [['items' => [
            ...($servicesModuleEnabled ? [
                ['route' => 'admin.services.index', 'active' => 'admin.services.*', 'label' => 'Layanan'],
                ['route' => 'admin.service-requests.index', 'active' => 'admin.service-requests.*', 'label' => 'Pengajuan Layanan'],
            ] : []),
            ...($complaintsModuleEnabled ? [['route' => 'admin.complaints.index', 'active' => 'admin.complaints.*', 'label' => 'Pengaduan Masyarakat']] : []),
        ]]]],
        [
            'label' => 'Data Desa',
            'width' => 'w-96',
            'sections' => [
                ['label' => 'Kependudukan', 'items' => [
                    ...($infographicsModuleEnabled ? [
                        ['route' => 'admin.village-populations.index', 'active' => 'admin.village-populations.*', 'label' => 'Data Penduduk'],
                        ['route' => 'admin.village-population-stats.index', 'active' => 'admin.village-population-stats.*', 'label' => 'Statistik Penduduk'],
                        ['route' => 'admin.village-population-demographics.index', 'active' => 'admin.village-population-demographics.*', 'label' => 'Demografi Penduduk'],
                    ] : []),
                    ['route' => 'admin.village-hamlets.index', 'active' => 'admin.village-hamlets.*', 'label' => 'Banjar / Dusun'],
                ]],
                ['label' => 'Geografi & Wilayah', 'items' => [
                    ...($profileModuleEnabled ? [['route' => 'admin.village-land-use-areas.index', 'active' => 'admin.village-land-use-areas.*', 'label' => 'Luas Wilayah Menurut Penggunaan']] : []),
                    ['route' => 'admin.village-map.edit', 'active' => 'admin.village-map.*', 'label' => 'Peta Desa'],
                    ...($infographicsModuleEnabled ? [[
                        'route' => 'admin.village-infographic-items.index', 'active' => 'admin.village-infographic-items.*',
                        'label' => 'Geografi & Iklim', 'parameters' => ['category' => 'geografi_iklim'],
                    ]] : []),
                ]],
                ['label' => 'Infrastruktur & Aset', 'items' => $infographicsModuleEnabled ? [[
                    'route' => 'admin.village-assets.index', 'active' => 'admin.village-assets.*', 'label' => 'Aset & Infrastruktur Desa',
                ]] : []],
                ['label' => 'Ekonomi', 'items' => $infographicsModuleEnabled ? [
                    ['route' => 'admin.village-infographic-items.index', 'active' => 'admin.village-infographic-items.*', 'label' => 'Jaring Pengaman Sosial', 'parameters' => ['category' => 'ekonomi_jps']],
                    ['route' => 'admin.village-infographic-items.index', 'active' => 'admin.village-infographic-items.*', 'label' => 'Koperasi Menurut Jenis', 'parameters' => ['category' => 'ekonomi_koperasi']],
                ] : []],
                ['label' => 'Kesehatan', 'items' => $infographicsModuleEnabled ? [[
                    'route' => 'admin.village-infographic-items.index', 'active' => 'admin.village-infographic-items.*', 'label' => 'Data Penyakit', 'parameters' => ['category' => 'kesehatan_penyakit'],
                ]] : []],
                ['label' => 'Pemerintahan & Keuangan', 'items' => [
                    ...($profileModuleEnabled ? [['route' => 'admin.officials.index', 'active' => 'admin.officials.*', 'label' => 'Aparatur Desa']] : []),
                    ...($transparencyModuleEnabled ? [
                        ['route' => 'admin.village-apbdes-items.index', 'active' => 'admin.village-apbdes-items.*', 'label' => 'APBDes'],
                        ['route' => 'admin.village-apbdes-documents.index', 'active' => 'admin.village-apbdes-documents.*', 'label' => 'Dokumen APBDes'],
                    ] : []),
                ]],
                ['label' => 'Kesejahteraan', 'items' => $desilModuleEnabled ? [[
                    'route' => 'admin.village-household-welfares.index', 'active' => 'admin.village-household-welfares.*', 'label' => 'Data Kesejahteraan (Desil)',
                ]] : []],
                ['label' => 'SDGs', 'items' => $infographicsModuleEnabled ? [[
                    'route' => 'admin.village-sdgs-scores.index', 'active' => 'admin.village-sdgs-scores.*', 'label' => 'Skor SDGs Desa',
                ]] : []],
                ['label' => 'Transparansi', 'items' => $transparencyModuleEnabled ? [
                    ['route' => 'admin.village-transparency-items.index', 'active' => 'admin.village-transparency-items.*', 'label' => 'Informasi Transparansi'],
                    ['route' => 'admin.village-transparency-documents.index', 'active' => 'admin.village-transparency-documents.*', 'label' => 'Dokumen Transparansi'],
                ] : []],
                ['label' => 'Indikator Data Desa', 'items' => $infographicsModuleEnabled ? [[
                    'route' => 'admin.village-infographic-items.index', 'active' => 'admin.village-infographic-items.*', 'label' => 'Indikator Data Desa',
                ]] : []],
            ],
        ],
        ['label' => 'Profil Desa', 'width' => 'w-64', 'sections' => [['items' => [
            ['route' => 'admin.village-settings.edit', 'active' => 'admin.village-settings.*', 'label' => 'Identitas & Pengaturan Desa'],
            ...($profileModuleEnabled ? [
                ['route' => 'admin.head-messages.index', 'active' => 'admin.head-messages.*', 'label' => 'Sambutan Kepala Desa'],
                ['route' => 'admin.profile-pages.index', 'active' => 'admin.profile-pages.*', 'label' => 'Halaman Profil Desa'],
            ] : []),
        ]]]],
        ['label' => 'Tata Kelola', 'width' => 'w-64', 'sections' => [['items' => [
            ['route' => 'admin.data-lineage.index', 'active' => 'admin.data-lineage.*', 'label' => 'Data Lineage & Governance'],
            ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'label' => 'Manajemen User'],
        ]]]],
        ['label' => 'Tautan Terkait', 'width' => 'w-64', 'sections' => [['items' => [[
            'route' => 'admin.related-links.index', 'active' => 'admin.related-links.*', 'label' => 'Tambah Tautan',
        ]]]]],
    ];
    $adminMenuGroups = collect($adminMenuGroups)
        ->map(function (array $group) {
            // Sembunyikan menu yang tidak diizinkan untuk role user (config/permissions.php).
            $group['sections'] = collect($group['sections'])
                ->map(function (array $section) {
                    $section['items'] = array_values(array_filter(
                        $section['items'],
                        fn (array $item) => \App\Support\AdminAccess::canAccessRoute(auth()->user(), $item['route'])
                    ));

                    return $section;
                })
                ->filter(fn (array $section) => count($section['items']) > 0)
                ->values()
                ->all();

            return $group;
        })
        ->filter(fn (array $group) => count($group['sections']) > 0)
        ->values()
        ->all();
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex flex-1 items-center">
                <div class="shrink-0 flex items-center"><a href="{{ route('dashboard') }}"><x-application-logo class="block h-9 w-auto fill-current text-gray-800" /></a></div>
                <div class="hidden sm:-my-px sm:ms-10 sm:flex sm:flex-1 sm:items-center sm:justify-center">
                    <div class="flex items-center space-x-4">
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">{{ __('Dashboard') }}</x-nav-link>
                        @if (auth()->user()?->isSuperAdmin())
                            <x-nav-link :href="route('super-admin.modules.index')" :active="request()->routeIs('super-admin.modules.*')">{{ __('Super Admin') }}</x-nav-link>
                        @endif
                        @if (auth()->user()?->canAccessAdminPanel())
                            @foreach ($adminMenuGroups as $group)
                                @php
                                    $groupActive = collect($group['sections'])->flatMap(fn (array $section) => $section['items'])->contains(fn (array $item) => request()->routeIs($item['active']));
                                @endphp
                                <x-dropdown align="left" :width="$group['width']" content-classes="bg-white p-4">
                                    <x-slot name="trigger">
                                        <button type="button" @class(['inline-flex items-center rounded-md border border-transparent px-2 py-2 text-sm font-medium leading-4 transition focus:outline-none', 'text-indigo-700' => $groupActive, 'text-gray-600 hover:text-gray-800' => ! $groupActive])>
                                            <span>{{ $group['label'] }}</span>
                                            @if ($groupActive)<span class="ms-1 h-1.5 w-1.5 rounded-full bg-indigo-600" aria-hidden="true"></span>@endif
                                            <svg class="ms-1 h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                        </button>
                                    </x-slot>
                                    <x-slot name="content">
                                        <div @class(['grid gap-x-6 gap-y-4' => count($group['sections']) > 1, 'grid-cols-3' => count($group['sections']) > 1])>
                                            @foreach ($group['sections'] as $section)
                                                <section @class(['border-t border-gray-100 pt-3' => count($group['sections']) > 1])>
                                                    @if (count($group['sections']) > 1)<h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $section['label'] }}</h3>@endif
                                                    @foreach ($section['items'] as $item)
                                                        <x-dropdown-link :href="route($item['route'], $item['parameters'] ?? [])" :active="request()->routeIs($item['active'])">{{ __($item['label']) }}</x-dropdown-link>
                                                    @endforeach
                                                </section>
                                            @endforeach
                                        </div>
                                    </x-slot>
                                </x-dropdown>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger"><button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150"><div>{{ Auth::user()->name }}</div><div class="ms-1"><svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg></div></button></x-slot>
                    <x-slot name="content">
                        @if (auth()->user()?->canAccessAdminPanel())<x-dropdown-link :href="route('admin.dashboard')">{{ __('Admin Dashboard') }}</x-dropdown-link>@endif
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">@csrf <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-dropdown-link></form>
                    </x-slot>
                </x-dropdown>
            </div>
            <div class="-me-2 flex items-center sm:hidden"><button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out"><svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24"><path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /><path :class="{'hidden': ! open, 'inline-flex': open}" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button></div>
        </div>
    </div>
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">{{ __('Dashboard') }}</x-responsive-nav-link>
            @if (auth()->user()?->canAccessAdminPanel())
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">{{ __('Admin Desa') }}</x-responsive-nav-link>
                @foreach ($adminMenuGroups as $group)
                    <div class="px-4 pt-3 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $group['label'] }}</div>
                    @foreach ($group['sections'] as $section)
                        @if (count($group['sections']) > 1)<div class="px-6 pt-2 text-xs font-medium text-gray-500">{{ $section['label'] }}</div>@endif
                        @foreach ($section['items'] as $item)<x-responsive-nav-link :href="route($item['route'], $item['parameters'] ?? [])" :active="request()->routeIs($item['active'])">{{ __($item['label']) }}</x-responsive-nav-link>@endforeach
                    @endforeach
                @endforeach
            @endif
            @if (auth()->user()?->isSuperAdmin())<x-responsive-nav-link :href="route('super-admin.modules.index')" :active="request()->routeIs('super-admin.modules.*')">{{ __('Super Admin') }}</x-responsive-nav-link>@endif
        </div>
        <div class="pt-4 pb-1 border-t border-gray-200"><div class="px-4"><div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div><div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div></div><div class="mt-3 space-y-1"><x-responsive-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link><form method="POST" action="{{ route('logout') }}">@csrf <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-responsive-nav-link></form></div></div>
    </div>
</nav>
