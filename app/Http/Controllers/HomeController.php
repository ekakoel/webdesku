<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsPeriodRequest;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\Gallery;
use App\Models\News;
use App\Models\ServiceRequest;
use App\Models\Slider;
use App\Models\Village;
use App\Models\VillageApbdesDocument;
use App\Models\VillageApbdesItem;
use App\Models\VillageAsset;
use App\Models\VillageHamlet;
use App\Models\VillageHeadMessage;
use App\Models\VillageInfographicItem;
use App\Models\VillageInstagramPost;
use App\Models\VillageLandUseArea;
use App\Models\VillageOfficial;
use App\Models\VillagePopulation;
use App\Models\VillagePopulationDemographic;
use App\Models\VillagePopulationStat;
use App\Models\VillageProfilePage;
use App\Models\VillageSdgsScore;
use App\Models\VillageService;
use App\Models\VillageTransparencyDocument;
use App\Models\VillageTransparencyItem;
use App\Services\StatisticsService;
use App\Services\VillageInformationService;
use App\Support\ModuleManager;
use App\Support\SdgsGoals;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HomeController extends Controller
{
    private const INFOGRAPHIC_TABS = [
        'geografi' => ['label' => 'Geografi & Iklim'],
        'kependudukan' => ['label' => 'Kependudukan'],
        'infrastruktur' => ['label' => 'Infrastruktur'],
        'ekonomi' => ['label' => 'Ekonomi'],
        'pemerintahan' => ['label' => 'Pemerintahan Desa'],
        'kesehatan' => ['label' => 'Kesehatan'],
        'sdgs' => ['label' => 'SDGs Desa'],
        'aset' => ['label' => 'Aset Desa'],
    ];

    private const INFOGRAPHIC_POPULATION_STAT_CATEGORIES = [
        VillagePopulationStat::CATEGORY_AGAMA,
        VillagePopulationStat::CATEGORY_PENDIDIKAN,
        VillagePopulationStat::CATEGORY_PEKERJAAN,
        VillagePopulationStat::CATEGORY_UMUR,
    ];

    public function index(): View
    {
        $village = $this->currentVillage();
        $moduleStates = $this->frontendModuleStates();

        $news = $moduleStates['news'] && Schema::hasTable('news')
            ? $this->publishedNewsQuery($village)->take(3)->get()
            : collect();
        $sliders = Schema::hasTable('sliders')
            ? $this->publishedSlidersQuery($village)->take(8)->get()
            : collect();
        $services = $moduleStates['services'] && Schema::hasTable('services')
            ? $this->publishedServicesQuery($village)->take(4)->get()
            : collect();
        $headMessage = $moduleStates['profile'] && Schema::hasTable('village_head_messages')
            ? $this->publishedHeadMessagesQuery($village)->first()
            : null;
        $officials = $moduleStates['profile'] && Schema::hasTable('village_officials')
            ? $this->publishedOfficialsQuery($village)->take(4)->get()
            : collect();
        $agendas = $moduleStates['agendas'] && Schema::hasTable('agendas')
            ? $this->publishedAgendasQuery($village)->take(4)->get()
            : collect();
        $announcements = $moduleStates['announcements'] && Schema::hasTable('announcements')
            ? $this->publishedAnnouncementsQuery($village)->take(3)->get()
            : collect();
        $galleries = $moduleStates['galleries'] && Schema::hasTable('galleries')
            ? $this->publishedGalleriesQuery($village)->take(4)->get()
            : collect();
        $instagramPosts = $village
            && $village->instagram_enabled
            && trim((string) $village->instagram_access_token) !== ''
            && Schema::hasTable('village_instagram_posts')
                ? VillageInstagramPost::query()
                    ->where('village_id', $village->id)
                    ->orderByDesc('posted_at')
                    ->orderByDesc('id')
                    ->take(6)
                    ->get()
                : collect();

        $population = $this->normalizedVillagePopulation($village);
        $populationTotal = $population['total'];
        $populationMale = $population['male'];
        $populationFemale = $population['female'];

        $hasGenderStats = $populationMale > 0 || $populationFemale > 0;

        $stats = [
            ['label' => 'Total Penduduk', 'value' => $populationTotal > 0 ? number_format($populationTotal, 0, ',', '.').' Jiwa' : '-'],
            ['label' => 'Penduduk Laki-laki', 'value' => $populationMale > 0 ? number_format($populationMale, 0, ',', '.').' Jiwa' : '-'],
            ['label' => 'Penduduk Perempuan', 'value' => $populationFemale > 0 ? number_format($populationFemale, 0, ',', '.').' Jiwa' : '-'],
            ['label' => 'Kepala Keluarga', 'value' => ($population['households'] ?? 0) > 0 ? number_format((int) $population['households'], 0, ',', '.').' KK' : '-'],
            ['label' => 'Luas Wilayah', 'value' => $village?->area_km2 ? number_format($village->area_km2, 2, ',', '.').' Km2' : '-'],
            ['label' => 'RT / RW', 'value' => $village ? (($village->rt_count ?? 0).' / '.($village->rw_count ?? 0)) : '-'],
        ];

        $populationChart = [
            'male' => $populationMale,
            'female' => $populationFemale,
            'has_data' => $hasGenderStats,
        ];

        return view('web.home', compact(
            'village',
            'news',
            'sliders',
            'services',
            'headMessage',
            'officials',
            'agendas',
            'announcements',
            'galleries',
            'instagramPosts',
            'stats',
            'populationChart',
            'moduleStates',
        ));
    }

    public function profil(): View
    {
        return $this->profilGambaran();
    }

    public function profilGambaran(): View
    {
        $data = $this->profileContext();
        $data['title'] = 'Gambaran Umum Desa';

        return view('web.profile.gambaran', $data);
    }

    public function profilSejarah(): View
    {
        $data = $this->profileContext();
        $data['title'] = 'Sejarah Desa';

        return view('web.profile.sejarah', $data);
    }

    public function profilVisiMisi(): View
    {
        $data = $this->profileContext();
        $data['title'] = 'Visi dan Misi';

        return view('web.profile.visimisi', $data);
    }

    public function profilOrganisasi(): View
    {
        $data = $this->profileContext();
        $data['title'] = 'Susunan Organisasi';

        return view('web.profile.organisasi', $data);
    }

    public function news(): View
    {
        $village = $this->currentVillage();
        $news = Schema::hasTable('news')
            ? $this->publishedNewsQuery($village)->paginate(9)
            : $this->emptyPaginator();

        return view('web.news.index', compact('news', 'village'));
    }

    public function newsShow(string $slug): View
    {
        $village = $this->currentVillage();

        if (! Schema::hasTable('news')) {
            throw new ModelNotFoundException;
        }

        $news = $this->publishedNewsQuery($village)
            ->where('slug', $slug)
            ->firstOrFail();

        if (Schema::hasColumn('news', 'view_count')) {
            $news->increment('view_count');
            $news->refresh();
        }

        $relatedNews = $this->publishedNewsQuery($village)
            ->whereKeyNot($news->id)
            ->take(3)
            ->get();

        return view('web.news.show', [
            'news' => $news,
            'relatedNews' => $relatedNews,
            'village' => $village,
            'title' => $news->title,
        ]);
    }

    public function agenda(): View
    {
        $village = $this->currentVillage();
        $status = (string) request()->query('status', 'all');
        $keyword = trim((string) request()->query('q', ''));
        $monthInput = trim((string) request()->query('month', ''));
        $dayInput = trim((string) request()->query('day', ''));

        $activeMonth = $this->resolveMonth($monthInput);
        $activeDay = $this->resolveDay($dayInput);

        if (! Schema::hasTable('agendas')) {
            return view('web.agenda.index', [
                'village' => $village,
                'agendas' => $this->emptyPaginator(),
                'mapAgendas' => collect(),
                'mapAgendaItems' => collect(),
                'status' => $status,
                'keyword' => $keyword,
                'activeMonth' => $activeMonth,
                'activeDay' => $activeDay,
                'calendarWeeks' => [],
                'monthPrev' => $activeMonth->copy()->subMonth()->format('Y-m'),
                'monthNext' => $activeMonth->copy()->addMonth()->format('Y-m'),
            ]);
        }

        $now = now();
        $query = $this->publishedAgendasQuery($village)
            ->when($keyword !== '', function (Builder $query) use ($keyword) {
                $query->where(function (Builder $subQuery) use ($keyword) {
                    $subQuery->where('title', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%")
                        ->orWhere('location', 'like', "%{$keyword}%");
                });
            })
            ->when($activeDay, fn (Builder $query) => $query->whereDate('start_at', $activeDay->toDateString()));

        if ($status === 'upcoming') {
            $query->whereNotNull('start_at')->where('start_at', '>', $now);
        } elseif ($status === 'ongoing') {
            $query->whereNotNull('start_at')
                ->where('start_at', '<=', $now)
                ->where(function (Builder $subQuery) use ($now) {
                    $subQuery->whereNull('end_at')->orWhere('end_at', '>=', $now);
                });
        } elseif ($status === 'done') {
            $query->where(function (Builder $subQuery) use ($now) {
                $subQuery->whereNotNull('end_at')->where('end_at', '<', $now)
                    ->orWhere(function (Builder $subSubQuery) use ($now) {
                        $subSubQuery->whereNull('end_at')->whereNotNull('start_at')->where('start_at', '<', $now);
                    });
            });
        }

        $mapAgendas = (clone $query)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->take(200)
            ->get();
        $mapAgendaItems = $mapAgendas->map(function (Agenda $agenda) {
            return [
                'id' => $agenda->id,
                'title' => $agenda->title,
                'location' => $agenda->location,
                'start_at' => $agenda->start_at?->translatedFormat('d M Y H:i'),
                'latitude' => $agenda->latitude,
                'longitude' => $agenda->longitude,
                'poster_url' => $agenda->poster_url,
            ];
        })->values();

        $agendas = $query->paginate(9)->withQueryString();
        $calendarWeeks = $this->buildAgendaCalendar($village, $activeMonth);
        $monthPrev = $activeMonth->copy()->subMonth()->format('Y-m');
        $monthNext = $activeMonth->copy()->addMonth()->format('Y-m');

        return view('web.agenda.index', compact(
            'village',
            'agendas',
            'mapAgendas',
            'mapAgendaItems',
            'status',
            'keyword',
            'activeMonth',
            'activeDay',
            'calendarWeeks',
            'monthPrev',
            'monthNext',
        ));
    }

    public function agendaShow(Agenda $agenda): View
    {
        $village = $this->currentVillage();

        if (Schema::hasColumn('agendas', 'is_published') && ! $agenda->is_published) {
            throw new ModelNotFoundException;
        }

        if ($village && $agenda->village_id !== $village->id) {
            throw new ModelNotFoundException;
        }

        $relatedAgendas = $this->publishedAgendasQuery($village)
            ->whereKeyNot($agenda->id)
            ->take(3)
            ->get();

        return view('web.agenda.show', [
            'agenda' => $agenda,
            'relatedAgendas' => $relatedAgendas,
            'village' => $village,
            'title' => $agenda->title,
        ]);
    }

    public function services(): View
    {
        $village = $this->currentVillage();
        $services = Schema::hasTable('services')
            ? $this->publishedServicesQuery($village)->paginate(12)
            : $this->emptyPaginator();

        return view('web.services.index', compact('services', 'village'));
    }

    public function serviceShow(string $slug): View
    {
        $village = $this->currentVillage();

        if (! Schema::hasTable('services')) {
            throw new ModelNotFoundException;
        }

        $service = $this->publishedServicesQuery($village)
            ->where('slug', $slug)
            ->firstOrFail();

        return view('web.services.show', [
            'service' => $service,
            'village' => $village,
            'title' => $service->name,
        ]);
    }

    public function serviceApply(Request $request, string $slug): RedirectResponse
    {
        $village = $this->currentVillage();

        if (! Schema::hasTable('services') || ! Schema::hasTable('service_requests')) {
            return back()->withErrors(['service' => 'Modul layanan belum aktif.']);
        }

        $service = $this->publishedServicesQuery($village)
            ->where('slug', $slug)
            ->firstOrFail();

        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'kk_number' => ['nullable', 'digits:16'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'nik.digits' => 'NIK harus 16 digit.',
            'kk_number.digits' => 'Nomor KK harus 16 digit.',
            'attachment.mimes' => 'Lampiran harus berupa PDF/JPG/PNG/WEBP.',
        ]);

        $ticketCode = $this->generateServiceTicketCode();
        $publicToken = $this->generateServicePublicToken();
        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('service-requests', 'public')
            : null;

        ServiceRequest::query()->create([
            'village_id' => $village?->id ?? $service->village_id,
            'service_id' => $service->id,
            'ticket_code' => $ticketCode,
            'public_token' => $publicToken,
            'applicant_name' => $validated['applicant_name'],
            'nik' => $validated['nik'],
            'kk_number' => $validated['kk_number'] ?? null,
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'],
            'description' => $validated['description'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => 'diajukan',
            'submitted_at' => now(),
        ]);

        return redirect()
            ->route('services.show', $service->slug)
            ->with('status', "Pengajuan layanan berhasil dikirim. Nomor tiket Anda: {$ticketCode}")
            ->with('ticket_code', $ticketCode)
            ->with('receipt_url', route('services.receipt', $publicToken));
    }

    public function serviceReceipt(string $token)
    {
        if (! Schema::hasTable('service_requests')) {
            throw new ModelNotFoundException;
        }

        $request = ServiceRequest::query()
            ->with('service', 'village')
            ->where('public_token', $token)
            ->firstOrFail();

        $qrPayload = implode("\n", [
            'BUKTI PENGAJUAN LAYANAN DESA',
            'Nomor Tiket: '.$request->ticket_code,
            'Layanan: '.($request->service?->name ?? '-'),
            'Nama Pemohon: '.$request->applicant_name,
            'Tanggal Pengajuan: '.($request->submitted_at?->format('d-m-Y H:i') ?? '-'),
        ]);

        $qrSvg = QrCode::format('svg')->size(180)->margin(0)->generate($qrPayload);

        return Pdf::loadView('web.services.receipt', [
            'serviceRequest' => $request,
            'qrSvg' => $qrSvg,
        ])->setPaper('a4')->stream('bukti-pengajuan-'.$request->ticket_code.'.pdf');
    }

    public function serviceStatus(Request $request): View
    {
        $ticket = Str::upper(trim((string) $request->query('ticket', '')));
        $serviceRequest = null;

        if ($ticket !== '' && Schema::hasTable('service_requests')) {
            $serviceRequest = ServiceRequest::query()
                ->with('service', 'village')
                ->where('ticket_code', $ticket)
                ->first();
        }

        return view('web.services.status', [
            'ticket' => $ticket,
            'serviceRequest' => $serviceRequest,
        ]);
    }

    public function complaints(): View
    {
        $village = $this->currentVillage();

        return view('web.complaints.index', [
            'village' => $village,
            'categories' => $this->complaintCategories(),
        ]);
    }

    public function complaintStore(Request $request): RedirectResponse
    {
        $village = $this->currentVillage();
        if (! $village || ! Schema::hasTable('complaints')) {
            return back()->withErrors(['complaint' => 'Modul pengaduan belum aktif.'])->withInput();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['required', 'string', 'max:7000'],
            'location' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid.',
            'attachment.mimes' => 'Lampiran harus berupa PDF/JPG/PNG/WEBP.',
        ]);

        $ticketCode = $this->generateComplaintTicketCode();
        $publicToken = $this->generateComplaintPublicToken();
        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('complaints', 'public')
            : null;

        Complaint::query()->create([
            'village_id' => $village->id,
            'ticket_code' => $ticketCode,
            'public_token' => $publicToken,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'location' => $validated['location'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => 'baru',
            'submitted_at' => now(),
        ]);

        return redirect()->route('complaints.index')
            ->with('complaint_ticket', $ticketCode)
            ->with('complaint_lookup_url', route('complaints.status', ['ticket' => $ticketCode]))
            ->with('status', "Pengaduan berhasil dikirim. Kode tiket Anda: {$ticketCode}");
    }

    public function complaintStatus(Request $request): View
    {
        $village = $this->currentVillage();
        $ticket = Str::upper(trim((string) $request->query('ticket', '')));
        $complaint = null;

        if ($ticket !== '' && Schema::hasTable('complaints')) {
            $query = Complaint::query()
                ->where('ticket_code', $ticket)
                ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));

            if (Schema::hasTable('complaint_responses')) {
                $query->with(['responses' => fn ($responseQuery) => $responseQuery->latest()]);
            }

            $complaint = $query->first();
        }

        return view('web.complaints.status', [
            'ticket' => $ticket,
            'complaint' => $complaint,
        ]);
    }

    public function statistik(StatisticsPeriodRequest $request, StatisticsService $statisticsService): View
    {
        $village = $this->currentVillage();
        $validated = $request->validated();
        $report = $statisticsService->report(
            $village,
            isset($validated['start_year']) ? (int) $validated['start_year'] : null,
            isset($validated['end_year']) ? (int) $validated['end_year'] : null,
        );

        return view('web.statistics.index', [
            'village' => $village,
            ...$report,
        ]);
    }

    public function statistikPdf(StatisticsPeriodRequest $request, StatisticsService $statisticsService)
    {
        $village = $this->currentVillage();
        $validated = $request->validated();
        $report = $statisticsService->report(
            $village,
            isset($validated['start_year']) ? (int) $validated['start_year'] : null,
            isset($validated['end_year']) ? (int) $validated['end_year'] : null,
        );
        $report['villageLogoPath'] = $this->villageLogoPath($village);

        $pdf = Pdf::loadView('pdf.statistics-report', $report)
            ->setPaper('a4');

        $pdf->getDomPDF()->addInfo('Title', 'Laporan Statistik Pemerintahan Desa '.$report['startYear'].($report['startYear'] === $report['endYear'] ? '' : '-'.$report['endYear']));
        $pdf->getDomPDF()->addInfo('Author', 'Pemerintah Desa '.($village?->name ?? ''));
        $pdf->getDomPDF()->addInfo('Subject', 'Laporan Statistik Desa');
        $pdf->getDomPDF()->addInfo('Creator', 'Sistem Informasi Desa');

        return $pdf->download($statisticsService->filename($report));
    }

    public function statistikExcel(StatisticsPeriodRequest $request, StatisticsService $statisticsService): StreamedResponse
    {
        $village = $this->currentVillage();
        $validated = $request->validated();
        $report = $statisticsService->report(
            $village,
            isset($validated['start_year']) ? (int) $validated['start_year'] : null,
            isset($validated['end_year']) ? (int) $validated['end_year'] : null,
        );

        return response()->streamDownload(function () use ($report): void {
            echo '<html><head><meta charset="UTF-8"></head><body>';
            echo '<table border="1">';
            echo '<tr><th colspan="4">Laporan Statistik Desa</th></tr>';
            echo '<tr><th>Nama Desa</th><td colspan="3">'.e($report['village']?->name ?? 'Pemerintah Desa').'</td></tr>';
            echo '<tr><th>Periode</th><td colspan="3">'.e($report['periodLabel']).'</td></tr>';
            echo '<tr><th>Tanggal Generate</th><td colspan="3">'.e($report['generatedAt']->translatedFormat('d F Y H:i')).'</td></tr>';
            echo '</table><br>';

            echo '<table border="1">';
            echo '<tr><th>Indikator</th><th>Nilai</th><th>Cakupan</th><th>Tipe</th></tr>';
            foreach ($report['kpis'] as $kpi) {
                echo '<tr><td>'.e($kpi['label']).'</td><td>'.e($kpi['value']).'</td><td>'.e($kpi['scope'] ?? '-').'</td><td>'.e($kpi['type'] ?? '-').'</td></tr>';
            }
            echo '</table><br>';

            echo '<table border="1">';
            echo '<tr><th>Periode</th><th>Berita</th><th>Agenda</th><th>Pengumuman</th><th>Galeri</th><th>Pengaduan</th><th>Pengajuan Layanan</th></tr>';
            foreach ($report['trend'] as $row) {
                echo '<tr>';
                echo '<td>'.e($row['label']).'</td>';
                echo '<td>'.(int) ($row['news'] ?? 0).'</td>';
                echo '<td>'.(int) ($row['agendas'] ?? 0).'</td>';
                echo '<td>'.(int) ($row['announcements'] ?? 0).'</td>';
                echo '<td>'.(int) ($row['galleries'] ?? 0).'</td>';
                echo '<td>'.(int) ($row['complaints'] ?? 0).'</td>';
                echo '<td>'.(int) ($row['service_requests'] ?? 0).'</td>';
                echo '</tr>';
            }
            echo '</table><br>';

            foreach ($report['infographicIndicators'] as $group) {
                echo '<table border="1">';
                echo '<tr><th colspan="6">'.e($group['label']).'</th></tr>';
                echo '<tr><th>Indikator</th><th>Nilai</th><th>Unit</th><th>Tahun</th><th>Sumber</th><th>Catatan</th></tr>';
                foreach ($group['items'] as $item) {
                    echo '<tr>';
                    echo '<td>'.e($item['title']).'</td>';
                    echo '<td>'.e($item['value'] ?? 'Data belum tersedia').'</td>';
                    echo '<td>'.e($item['unit'] ?? '-').'</td>';
                    echo '<td>'.e($item['year'] ?? 'Terkini').'</td>';
                    echo '<td>'.e($item['source'] ?? '-').'</td>';
                    echo '<td>'.e($item['notes'] ?? $item['description'] ?? '-').'</td>';
                    echo '</tr>';
                }
                echo '</table><br>';
            }

            echo '<table border="1">';
            echo '<tr><th>Data</th><th>Metode Perhitungan</th></tr>';
            foreach ($report['methodology'] as $label => $description) {
                echo '<tr><td>'.e($label).'</td><td>'.e($description).'</td></tr>';
            }
            echo '</table>';
            echo '</body></html>';
        }, $statisticsService->excelFilename($report), [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function transparansi(): View
    {
        $village = $this->currentVillage();
        $tab = (string) request()->query('tab', 'apbdes');
        if (! in_array($tab, ['apbdes', 'dokumen'], true)) {
            $tab = 'apbdes';
        }
        $year = (int) request()->query('year', 0);
        $apbdesData = $this->resolveApbdesDataset($village, $year);
        $apbdesYears = $apbdesData['years'];
        $selectedYear = $apbdesData['selected_year'];
        $apbdesItems = $apbdesData['items'];
        $apbdesSummary = $apbdesData['summary'];
        $apbdesDocuments = Schema::hasTable('village_apbdes_documents')
            ? $this->publishedApbdesDocumentQuery($village)
                ->when($selectedYear > 0, fn (Builder $query) => $query->where(function (Builder $subQuery) use ($selectedYear) {
                    $subQuery->where('fiscal_year', $selectedYear)->orWhereNull('fiscal_year');
                }))
                ->orderByDesc('fiscal_year')
                ->orderBy('sort_order')
                ->get()
            : collect();
        $apbdesDocumentTotal = $apbdesDocuments->count();

        $transparencyItems = Schema::hasTable('village_transparency_items')
            ? $this->publishedTransparencyQuery($village)
                ->when($selectedYear > 0, fn (Builder $query) => $query->where(function (Builder $subQuery) use ($selectedYear) {
                    $subQuery->where('fiscal_year', $selectedYear)->orWhereNull('fiscal_year');
                }))
                ->orderByDesc('fiscal_year')
                ->orderBy('category')
                ->orderBy('sort_order')
                ->get()
            : collect();
        $transparencyDocuments = Schema::hasTable('village_transparency_documents')
            ? $this->publishedTransparencyDocumentQuery($village)
                ->when($selectedYear > 0, fn (Builder $query) => $query->where(function (Builder $subQuery) use ($selectedYear) {
                    $subQuery->where('fiscal_year', $selectedYear)->orWhereNull('fiscal_year');
                }))
                ->orderByDesc('fiscal_year')
                ->orderBy('category')
                ->orderBy('sort_order')
                ->get()
            : collect();
        $documentReportTotal = $transparencyDocuments->count();
        $transparencyCategories = $transparencyDocuments->groupBy('category');

        return view('web.transparency.index', [
            'village' => $village,
            'tab' => $tab,
            'apbdesYears' => $apbdesYears,
            'selectedYear' => $selectedYear > 0 ? $selectedYear : null,
            'apbdesItems' => $apbdesItems,
            'apbdesSummary' => $apbdesSummary,
            'documentReportTotal' => $documentReportTotal,
            'apbdesDocuments' => $apbdesDocuments,
            'apbdesDocumentTotal' => $apbdesDocumentTotal,
            'transparencyItems' => $transparencyItems,
            'transparencyDocuments' => $transparencyDocuments,
            'transparencyCategories' => $transparencyCategories,
        ]);
    }

    public function infografis(Request $request, VillageInformationService $villageInformationService): View
    {
        return view('web.infographics.index', $villageInformationService->build($this->currentVillage(), $request->only(['tab', 'type', 'q', 'year'])));
    }

    public function galeri(): View
    {
        $village = $this->currentVillage();
        $galleries = Schema::hasTable('galleries')
            ? $this->publishedGalleriesQuery($village)->paginate(12)
            : $this->emptyPaginator();

        return view('web.gallery.index', compact('galleries', 'village'));
    }

    public function pengumuman(): View
    {
        $village = $this->currentVillage();
        $keyword = trim((string) request()->query('q', ''));
        $type = (string) request()->query('type', 'all');

        $announcements = Schema::hasTable('announcements')
            ? $this->publishedAnnouncementsQuery($village)
                ->when($type !== 'all', fn (Builder $query) => $query->where('type', $type))
                ->when($keyword !== '', function (Builder $query) use ($keyword) {
                    $query->where(function (Builder $subQuery) use ($keyword) {
                        $subQuery->where('title', 'like', "%{$keyword}%")
                            ->orWhere('content', 'like', "%{$keyword}%");
                    });
                })
                ->paginate(12)
                ->withQueryString()
            : $this->emptyPaginator();

        return view('web.announcements.index', [
            'announcements' => $announcements,
            'village' => $village,
            'keyword' => $keyword,
            'selectedType' => $type,
            'typeOptions' => \App\Models\Announcement::typeOptions(),
        ]);
    }

    public function peraturan(): View
    {
        $village = $this->currentVillage();
        $keyword = trim((string) request()->query('q', ''));

        $regulations = Schema::hasTable('announcements')
            ? $this->publishedRegulationsQuery($village)
                ->when($keyword !== '', function (Builder $query) use ($keyword) {
                    $query->where(function (Builder $subQuery) use ($keyword) {
                        $subQuery->where('title', 'like', "%{$keyword}%")
                            ->orWhere('content', 'like', "%{$keyword}%")
                            ->orWhere('attachment_name', 'like', "%{$keyword}%");
                    });
                })
                ->paginate(12)
                ->withQueryString()
            : $this->emptyPaginator();

        return view('web.regulations.index', [
            'regulations' => $regulations,
            'village' => $village,
            'keyword' => $keyword,
        ]);
    }

    public function regulationDownload(Announcement $announcement)
    {
        if ($announcement->type !== Announcement::TYPE_PERATURAN) {
            throw new ModelNotFoundException;
        }

        if (Schema::hasColumn('announcements', 'is_published') && ! $announcement->is_published) {
            throw new ModelNotFoundException;
        }

        $village = $this->currentVillage();
        if ($village && $announcement->village_id !== $village->id) {
            throw new ModelNotFoundException;
        }

        if (! $announcement->hasLocalAttachment() || ! $announcement->attachment_path || ! Storage::disk('public')->exists($announcement->attachment_path)) {
            throw new ModelNotFoundException;
        }

        $downloadName = $announcement->attachment_name ?: basename($announcement->attachment_path);

        return Storage::disk('public')->download($announcement->attachment_path, $downloadName);
    }

    public function kontak(): View
    {
        $village = $this->currentVillage();

        return view('web.page', [
            'title' => 'Kontak',
            'description' => $village?->address
                ? "Alamat: {$village->address}. Telepon: ".($village->phone ?? '-').'. Email: '.($village->email ?? '-').'.'
                : 'Informasi kontak kantor desa.',
        ]);
    }

    private function currentVillage(): ?Village
    {
        if (! Schema::hasTable('villages')) {
            return null;
        }

        return app()->bound('currentVillage')
            ? app('currentVillage')
            : Village::query()->first();
    }

    private function villageLogoPath(?Village $village): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $logo = trim((string) ($village?->logo ?? ''));
        if ($logo !== '' && ! Str::startsWith($logo, ['http://', 'https://', '//'])) {
            $path = Storage::disk('public')->path($logo);
            if (is_file($path)) {
                return $path;
            }
        }

        $fallback = public_path('icons/icon_desa.png');

        return is_file($fallback) ? $fallback : null;
    }

    private function profileContext(): array
    {
        $village = $this->currentVillage();
        $population = $this->normalizedVillagePopulation($village);

        $stats = [
            ['label' => 'Penduduk', 'value' => $population['total'] > 0 ? number_format($population['total'], 0, ',', '.').' Jiwa' : '-'],
            ['label' => 'Kepala Keluarga', 'value' => ($population['households'] ?? 0) > 0 ? number_format((int) $population['households'], 0, ',', '.').' KK' : '-'],
            ['label' => 'Luas Wilayah', 'value' => $village?->area_km2 ? number_format($village->area_km2, 2, ',', '.').' Km2' : '-'],
            ['label' => 'RT / RW', 'value' => $village ? (($village->rt_count ?? 0).' / '.($village->rw_count ?? 0)) : '-'],
        ];

        $missions = $village?->mission
            ? preg_split('/\r\n|\r|\n/', (string) $village->mission) ?: []
            : [];

        $officials = Schema::hasTable('village_officials')
            ? $this->publishedOfficialsQuery($village)->take(24)->get()
            : collect();

        $profilePages = collect();
        if ($village && Schema::hasTable('village_profile_pages')) {
            $profilePages = VillageProfilePage::query()
                ->where('village_id', $village->id)
                ->where('is_published', true)
                ->get()
                ->keyBy('slug');
        }

        return [
            'village' => $village,
            'stats' => $stats,
            'missions' => array_values(array_filter(array_map('trim', $missions))),
            'officials' => $officials,
            'gambaran' => $this->gambaranProfileData($village, $profilePages->get(VillageProfilePage::SLUG_GAMBARAN)),
            'sejarahData' => $this->sejarahProfileData($village, $profilePages->get(VillageProfilePage::SLUG_SEJARAH)),
            'visiMisiData' => $this->visiMisiProfileData($village, $profilePages->get(VillageProfilePage::SLUG_VISIMISI)),
            'organisasiData' => $this->organisasiProfileData($village, $officials, $profilePages->get(VillageProfilePage::SLUG_ORGANISASI)),
            'profilePages' => $profilePages,
        ];
    }

    private function gambaranProfileData(?Village $village, ?VillageProfilePage $page = null): array
    {
        $population = $this->normalizedVillagePopulation($village);
        $populationSeries = collect();
        $religionStats = collect();
        $populationStatsByCategory = collect();
        $landUseRows = collect();
        if ($village && Schema::hasTable('village_populations')) {
            $populationSeries = $this->publishedPopulationQuery($village)
                ->orderBy('year')
                ->get()
                ->map(fn (VillagePopulation $item) => [
                    'year' => (int) $item->year,
                    'male' => (int) $item->male,
                    'female' => (int) $item->female,
                    'total' => (int) $item->total(),
                    'kk' => (int) $item->households,
                ])
                ->values();
        }
        $populationStatsGrouped = $this->resolveLatestPopulationStatsByCategory($village);
        if ($populationStatsGrouped->isNotEmpty()) {
            $populationStatsByCategory = $populationStatsGrouped
                ->map(function ($rows) {
                    return collect($rows)->map(function (VillagePopulationStat $row) {
                        return [
                            'label' => (string) $row->label,
                            'value' => (int) $row->value,
                        ];
                    })->values()->all();
                });
            $religionStats = collect($populationStatsByCategory->get(VillagePopulationStat::CATEGORY_AGAMA, []));
        }
        if ($village && Schema::hasTable('village_land_use_areas')) {
            $latestLandUseYear = $this->publishedLandUseQuery($village)->max('fiscal_year');
            $landUseRows = $this->publishedLandUseQuery($village)
                ->when($latestLandUseYear, fn (Builder $query) => $query->where('fiscal_year', (int) $latestLandUseYear))
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get()
                ->map(function (VillageLandUseArea $row) {
                    $unit = trim((string) ($row->unit ?: 'Ha'));

                    return [
                        'label' => (string) $row->label,
                        'value' => number_format((float) $row->area_value, 2, ',', '.').' '.$unit,
                    ];
                })
                ->values();
        }

        $data = [
            'deskripsi' => (string) ($village?->description ?? ''),
            'koordinat' => [
                'latitude' => $village?->latitude,
                'longitude' => $village?->longitude,
            ],
            'batas' => [
                'utara' => null,
                'selatan' => null,
                'barat' => null,
                'timur' => null,
            ],
            'luas' => $landUseRows->all(),
            'orbitasi' => [],
            'penduduk' => [
                'kk' => (int) ($population['households'] ?? 0),
                'male' => $population['male'],
                'female' => $population['female'],
                'total' => $population['total'],
            ],
            'pendidikan' => [],
            'agama' => [],
            'kesehatan' => [],
            'pekerjaan' => [],
            'penduduk_per_tahun' => $populationSeries->all(),
            'agama' => $religionStats->all(),
            'statistik_kategori_penduduk' => $populationStatsByCategory->toArray(),
        ];

        $merged = $this->mergeProfilePageData($data, $page);
        $merged['penduduk']['kk'] = (int) ($population['households'] ?? 0);
        $merged['penduduk']['male'] = $population['male'];
        $merged['penduduk']['female'] = $population['female'];
        $merged['penduduk']['total'] = $population['total'];
        if ($religionStats->isNotEmpty()) {
            $merged['agama'] = $religionStats->all();
        }
        if ($populationStatsByCategory->isNotEmpty()) {
            $merged['statistik_kategori_penduduk'] = $populationStatsByCategory->toArray();
        }
        $merged['luas'] = $landUseRows->all();

        return $merged;
    }

    private function sejarahProfileData(?Village $village, ?VillageProfilePage $page = null): array
    {
        $data = [
            'ringkasan' => (string) ($village?->history ?? ''),
            'pemekaran' => [],
            'cakupan_awal' => null,
            'batas' => [],
            'perbekel' => [],
            'banjar_dinas' => [],
        ];

        return $this->mergeProfilePageData($data, $page);
    }

    private function visiMisiProfileData(?Village $village, ?VillageProfilePage $page = null): array
    {
        $missions = $village?->mission
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $village->mission) ?: [])))
            : [];

        $data = [
            'visi' => (string) ($village?->vision ?? ''),
            'misi_pokok' => $missions,
        ];

        return $this->mergeProfilePageData($data, $page);
    }

    private function organisasiProfileData(?Village $village, $officials, ?VillageProfilePage $page = null): array
    {
        $grouped = collect($officials)->groupBy(fn ($official) => $official->unit ?: 'Pemerintahan Desa');

        $data = [
            'judul' => 'Susunan Organisasi Pemerintah Desa '.($village?->name ?? ''),
            'kelompok' => $grouped,
        ];

        return $this->mergeProfilePageData($data, $page);
    }

    private function mergeProfilePageData(array $base, ?VillageProfilePage $page): array
    {
        if (! $page) {
            return $base;
        }

        $payload = is_array($page->payload) ? $page->payload : [];
        $data = $payload !== [] ? array_replace_recursive($base, $payload) : $base;

        $data['_page'] = [
            'title' => $page->title,
            'subtitle' => $page->subtitle,
            'content' => $page->content,
            'source_url' => $page->source_url,
            'slug' => $page->slug,
        ];

        if ($page->source_url) {
            $data['sumber'] = $page->source_url;
        }

        if ($page->content) {
            if ($page->slug === VillageProfilePage::SLUG_GAMBARAN) {
                $data['deskripsi'] = $page->content;
            } elseif ($page->slug === VillageProfilePage::SLUG_SEJARAH) {
                $data['ringkasan'] = $page->content;
            } elseif ($page->slug === VillageProfilePage::SLUG_VISIMISI) {
                $data['visi'] = $page->content;
            } elseif ($page->slug === VillageProfilePage::SLUG_ORGANISASI) {
                $data['pengantar'] = $page->content;
            }
        }

        return $data;
    }

    private function normalizedVillagePopulation(?Village $village): array
    {
        $latestPopulation = null;
        if ($village && Schema::hasTable('village_populations')) {
            $latestPopulation = $this->publishedPopulationQuery($village)
                ->orderByDesc('year')
                ->orderBy('sort_order')
                ->first();
        }

        $male = (int) ($latestPopulation?->male ?? $village?->population_male ?? 0);
        $female = (int) ($latestPopulation?->female ?? $village?->population_female ?? 0);
        $households = (int) ($latestPopulation?->households ?? $village?->households ?? 0);
        $total = $male + $female;

        if ($total <= 0) {
            $total = (int) ($village?->population ?? 0);
        }

        if ($total > 0) {
            if ($male > 0 && $female === 0) {
                $female = max($total - $male, 0);
            } elseif ($female > 0 && $male === 0) {
                $male = max($total - $female, 0);
            } elseif ($male === 0 && $female === 0) {
                $male = (int) floor($total / 2);
                $female = max($total - $male, 0);
            }
        } else {
            $total = max($male + $female, 0);
        }

        return [
            'total' => $total,
            'male' => $male,
            'female' => $female,
            'households' => $households,
        ];
    }

    private function publishedNewsQuery(?Village $village): Builder
    {
        return News::query()
            ->when(Schema::hasColumn('news', 'created_by'), fn (Builder $query) => $query->with('author'))
            ->when(Schema::hasTable('news_images'), fn (Builder $query) => $query->with('images'))
            ->when(Schema::hasColumn('news', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->latest('published_at')
            ->latest();
    }

    private function publishedServicesQuery(?Village $village): Builder
    {
        return VillageService::query()
            ->when(Schema::hasColumn('services', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->orderByDesc('is_featured')
            ->latest();
    }

    private function publishedAgendasQuery(?Village $village): Builder
    {
        return Agenda::query()
            ->when(Schema::hasColumn('agendas', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->orderByRaw('CASE WHEN start_at IS NULL THEN 2 WHEN start_at >= ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('start_at');
    }

    private function publishedOfficialsQuery(?Village $village): Builder
    {
        return VillageOfficial::query()
            ->when(Schema::hasColumn('village_officials', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->orderByDesc('is_highlighted')
            ->orderBy('sort_order')
            ->latest();
    }

    private function publishedHeadMessagesQuery(?Village $village): Builder
    {
        return VillageHeadMessage::query()
            ->when(Schema::hasColumn('village_head_messages', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->latest();
    }

    private function publishedAnnouncementsQuery(?Village $village): Builder
    {
        return Announcement::query()
            ->when(Schema::hasTable('announcement_images'), fn (Builder $query) => $query->with('images'))
            ->when(Schema::hasColumn('announcements', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->latest();
    }

    private function publishedRegulationsQuery(?Village $village): Builder
    {
        return $this->publishedAnnouncementsQuery($village)
            ->where('type', Announcement::TYPE_PERATURAN);
    }

    private function publishedGalleriesQuery(?Village $village): Builder
    {
        return Gallery::query()
            ->when(Schema::hasColumn('galleries', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->latest();
    }

    private function publishedSlidersQuery(?Village $village): Builder
    {
        return Slider::query()
            ->when(Schema::hasColumn('sliders', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when(Schema::hasColumn('sliders', 'is_active'), fn (Builder $query) => $query->where('is_active', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->orderBy('sort_order')
            ->latest();
    }

    private function publishedAssetsQuery(?Village $village): Builder
    {
        return VillageAsset::query()
            ->when(Schema::hasColumn('village_assets', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id))
            ->orderBy('sort_order')
            ->latest();
    }

    private function publishedPopulationQuery(?Village $village): Builder
    {
        return VillagePopulation::query()
            ->when(Schema::hasColumn('village_populations', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedPopulationStatsQuery(?Village $village): Builder
    {
        return VillagePopulationStat::query()
            ->when(Schema::hasColumn('village_population_stats', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function resolveLatestPopulationStatsByCategory(?Village $village, ?int $year = null, ?array $categories = null): \Illuminate\Support\Collection
    {
        if (! $village || ! Schema::hasTable('village_population_stats')) {
            return collect();
        }

        $activeYear = $year && $year > 0
            ? $year
            : (int) ($this->publishedPopulationStatsQuery($village)->max('year') ?? 0);
        if ($activeYear <= 0) {
            return collect();
        }

        return $this->publishedPopulationStatsQuery($village)
            ->where('year', $activeYear)
            ->when($categories, fn (Builder $query) => $query->whereIn('category', $categories))
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->groupBy('category');
    }

    private function populationSummary(?VillagePopulation $population): array
    {
        if (! $population) {
            return [
                'available' => false,
                'gender_ratio' => null,
            ];
        }

        $female = (int) $population->female;

        return [
            'available' => true,
            'gender_ratio' => $female > 0 ? ((int) $population->male / $female) * 100 : null,
        ];
    }

    private function publishedPopulationDemographicsQuery(?Village $village): Builder
    {
        return VillagePopulationDemographic::query()
            ->where('is_published', true)
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function populationDemographicSegments(?Village $village, ?int $year, string $dimension): \Illuminate\Support\Collection
    {
        if (! $village || ! $year || ! Schema::hasTable('village_population_demographics')) {
            return collect();
        }

        $rows = $this->publishedPopulationDemographicsQuery($village)
            ->when($dimension === VillagePopulationDemographic::DIMENSION_HAMLET, fn (Builder $query) => $query->with('hamlet'))
            ->where('year', $year)
            ->where('dimension', $dimension)
            ->orderBy('sort_order')
            ->orderBy('segment_label')
            ->orderBy('id')
            ->get()
            ->filter(function (VillagePopulationDemographic $row) use ($dimension) {
                return $dimension === VillagePopulationDemographic::DIMENSION_HAMLET
                    ? $row->hamlet?->name !== null
                    : trim((string) $row->segment_label) !== '';
            });

        return $rows->groupBy(fn (VillagePopulationDemographic $row) => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET
            ? 'hamlet-'.$row->village_hamlet_id
            : $row->segment_key)
            ->map(function ($segmentRows) use ($dimension) {
                $first = $segmentRows->first();
                $male = (int) $segmentRows->where('gender', VillagePopulationDemographic::GENDER_LAKI_LAKI)->sum('value');
                $female = (int) $segmentRows->where('gender', VillagePopulationDemographic::GENDER_PEREMPUAN)->sum('value');

                return [
                    'key' => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET ? $first->village_hamlet_id : $first->segment_key,
                    'label' => $dimension === VillagePopulationDemographic::DIMENSION_HAMLET ? $first->hamlet->name : $first->segment_label,
                    'male' => $male,
                    'female' => $female,
                    'total' => $male + $female,
                ];
            })
            ->values();
    }

    private function householdHeadGender(?Village $village, ?int $year): array
    {
        if (! $village || ! $year || ! Schema::hasTable('village_population_stats')) {
            return ['available' => false, 'male' => 0, 'female' => 0, 'total' => 0];
        }

        $rows = $this->publishedPopulationStatsQuery($village)
            ->where('year', $year)
            ->where('category', VillagePopulationStat::CATEGORY_KEPALA_KELUARGA_GENDER)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $male = (int) $rows->filter(fn (VillagePopulationStat $row) => $this->populationGenderFromLabel($row->label) === VillagePopulationDemographic::GENDER_LAKI_LAKI)->sum('value');
        $female = (int) $rows->filter(fn (VillagePopulationStat $row) => $this->populationGenderFromLabel($row->label) === VillagePopulationDemographic::GENDER_PEREMPUAN)->sum('value');

        return [
            'available' => $rows->isNotEmpty(),
            'male' => $male,
            'female' => $female,
            'total' => $male + $female,
        ];
    }

    private function populationGenderFromLabel(?string $label): ?string
    {
        $normalized = str_replace(['-', '_'], ' ', Str::lower(Str::ascii(trim((string) $label))));
        $normalized = Str::squish($normalized);

        return match ($normalized) {
            'laki laki', 'laki' => VillagePopulationDemographic::GENDER_LAKI_LAKI,
            'perempuan' => VillagePopulationDemographic::GENDER_PEREMPUAN,
            default => null,
        };
    }

    private function populationQualityWarnings(?VillagePopulation $population, array $demographics, array $householdHeadGender): array
    {
        if (! $population) {
            return [];
        }

        $warnings = [];
        foreach ([
            'hamlet' => 'Jumlah penduduk menurut Dusun/Banjar belum sama dengan ringkasan penduduk.',
            'citizenship' => 'Jumlah penduduk menurut kewarganegaraan belum sama dengan ringkasan penduduk.',
        ] as $key => $message) {
            $rows = $demographics[$key] ?? collect();
            if ($rows->isNotEmpty() && ((int) $rows->sum('male') !== (int) $population->male || (int) $rows->sum('female') !== (int) $population->female)) {
                $warnings[] = $message;
            }
        }

        $ethnicityRows = $demographics['ethnicity'] ?? collect();
        if ($ethnicityRows->isNotEmpty() && (int) $ethnicityRows->sum('total') !== $population->total()) {
            $warnings[] = 'Jumlah penduduk menurut suku/etnis belum sama dengan total penduduk.';
        }

        if ($householdHeadGender['available'] && $householdHeadGender['total'] !== (int) $population->households) {
            $warnings[] = 'Total kepala keluarga berdasarkan jenis kelamin berbeda dari jumlah KK pada ringkasan penduduk.';
        }

        return $warnings;
    }

    private function publishedLandUseQuery(?Village $village): Builder
    {
        return VillageLandUseArea::query()
            ->when(Schema::hasColumn('village_land_use_areas', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function geographyData(?Village $village, ?int $requestedYear): array
    {
        $hamletCount = null;
        if ($village && Schema::hasTable('village_hamlets')) {
            $hamletCount = VillageHamlet::query()
                ->where('village_id', $village->id)
                ->where('is_active', true)
                ->count();
        }

        $landUseYear = $requestedYear;
        $landUseItems = collect();
        if ($village && Schema::hasTable('village_land_use_areas')) {
            $landUseQuery = $this->publishedLandUseQuery($village);
            if ($landUseYear === null) {
                $landUseYear = $landUseQuery->whereNotNull('fiscal_year')->max('fiscal_year');
            }

            $landUseItems = $this->publishedLandUseQuery($village)
                ->when($landUseYear !== null, fn (Builder $query) => $query->where('fiscal_year', $landUseYear), fn (Builder $query) => $query->whereNull('fiscal_year'))
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get();
        }

        $climateYear = $requestedYear;
        $climateItems = collect();
        if ($village && Schema::hasTable('village_infographic_items')) {
            $climateQuery = $this->publishedOtherInfographicQuery($village)
                ->where('category', 'geografi_iklim');
            if ($climateYear === null) {
                $climateYear = (clone $climateQuery)->whereNotNull('year')->max('year');
            }

            $climateItems = $climateQuery
                ->where(function (Builder $query) use ($climateYear) {
                    $query->whereNull('year');

                    if ($climateYear !== null) {
                        $query->orWhere('year', $climateYear);
                    }
                })
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get();
        }

        return [
            'area_km2' => $village?->area_km2 === null ? null : (float) $village->area_km2,
            'hamlet_count' => $hamletCount,
            'land_use_items' => $landUseItems,
            'land_use_year' => $landUseYear === null ? null : (int) $landUseYear,
            'climate_items' => $climateItems,
            'climate_year' => $climateYear === null ? null : (int) $climateYear,
            'latitude' => $village?->latitude === null ? null : (float) $village->latitude,
            'longitude' => $village?->longitude === null ? null : (float) $village->longitude,
        ];
    }

    private function infrastructureData(?Village $village): array
    {
        $sections = [
            'pendidikan' => ['label' => 'Sarana Pendidikan', 'empty_message' => 'Data sarana pendidikan belum tersedia.'],
            'kesehatan' => ['label' => 'Sarana Kesehatan', 'empty_message' => 'Data sarana kesehatan belum tersedia.'],
            'tempat_ibadah' => ['label' => 'Tempat Ibadah', 'empty_message' => 'Data tempat ibadah belum tersedia.'],
        ];

        $assetsByType = collect();
        if ($village && Schema::hasTable('village_assets')) {
            $assetsByType = $this->publishedAssetsQuery($village)
                ->whereIn('type', array_keys($sections))
                ->get()
                ->groupBy('type');
        }

        foreach ($sections as $type => &$section) {
            $section['items'] = $assetsByType->get($type, collect())->values();
            $section['count'] = $section['items']->count();
        }
        unset($section);

        return $sections;
    }

    private function economyData(?Village $village, ?int $requestedYear): array
    {
        $facilities = collect();
        if ($village && Schema::hasTable('village_assets')) {
            $facilities = $this->publishedAssetsQuery($village)
                ->whereIn('type', ['umkm', 'pasar'])
                ->get();
        }

        $economicYears = collect();
        $jpsItems = collect();
        $cooperativeItems = collect();
        $resolvedYear = $requestedYear;
        if ($village && Schema::hasTable('village_infographic_items')) {
            $economicItems = $this->publishedOtherInfographicQuery($village)
                ->whereIn('category', ['ekonomi_jps', 'ekonomi_koperasi']);
            $economicYears = (clone $economicItems)
                ->whereNotNull('year')
                ->select('year')
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year');
            $resolvedYear ??= $economicYears->first();

            if ($resolvedYear !== null) {
                $itemsByCategory = $economicItems
                    ->where('year', $resolvedYear)
                    ->orderBy('sort_order')
                    ->orderBy('title')
                    ->get()
                    ->groupBy('category');
                $jpsItems = $itemsByCategory->get('ekonomi_jps', collect())->values();
                $cooperativeItems = $itemsByCategory->get('ekonomi_koperasi', collect())->values();
            }
        }

        return [
            'facilities' => $facilities,
            'umkm_count' => $facilities->where('type', 'umkm')->count(),
            'market_count' => $facilities->where('type', 'pasar')->count(),
            'economic_years' => $economicYears,
            'resolved_year' => $resolvedYear === null ? null : (int) $resolvedYear,
            'jps_items' => $jpsItems,
            'cooperative_items' => $cooperativeItems,
            'cooperative_total' => $cooperativeItems->sum(fn (VillageInfographicItem $item) => (float) $item->value),
        ];
    }

    private function governmentData(?Village $village, int $requestedYear): array
    {
        $officials = $village && Schema::hasTable('village_officials')
            ? $this->publishedOfficialsQuery($village)->get()
            : collect();
        $apbdes = $this->resolveApbdesDataset($village, $requestedYear);
        $regulations = $village && Schema::hasTable('announcements')
            ? $this->publishedRegulationsQuery($village)->take(24)->get()
            : collect();

        return [
            'officials' => $officials,
            'apbdes_years' => $apbdes['years'],
            'apbdes_year' => $apbdes['selected_year'],
            'apbdes_items' => $apbdes['items'],
            'apbdes_summary' => $apbdes['summary'],
            'regulations' => $regulations,
        ];
    }

    private function healthData(?Village $village, ?int $requestedYear): array
    {
        $healthYears = collect();
        $resolvedYear = $requestedYear;
        $items = collect();

        if ($village && Schema::hasTable('village_infographic_items')) {
            $diseaseQuery = $this->publishedOtherInfographicQuery($village)
                ->where('category', 'kesehatan_penyakit');
            $healthYears = (clone $diseaseQuery)
                ->whereNotNull('year')
                ->select('year')
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year');
            $resolvedYear ??= $healthYears->first();

            if ($resolvedYear !== null) {
                $items = $diseaseQuery
                    ->where('year', $resolvedYear)
                    ->orderBy('sort_order')
                    ->orderBy('title')
                    ->get()
                    ->map(fn (VillageInfographicItem $item) => [
                        'title' => $item->title,
                        'value' => (float) $item->value,
                        'unit' => $item->unit,
                    ])
                    ->values();
            }
        }

        $units = $items->pluck('unit')->filter()->unique()->values();
        $totalCases = $units->count() === 1 && $units->first() === 'kasus'
            ? $items->sum('value')
            : null;

        return [
            'years' => $healthYears,
            'resolved_year' => $resolvedYear === null ? null : (int) $resolvedYear,
            'items' => $items,
            'total_cases' => $totalCases,
        ];
    }

    private function sdgsData(?Village $village, ?int $requestedYear): array
    {
        $years = collect();
        $resolvedYear = $requestedYear;
        $snapshot = null;

        if ($village && Schema::hasTable('village_sdgs_scores')) {
            $query = VillageSdgsScore::query()
                ->where('village_id', $village->id)
                ->where('is_published', true);
            $years = (clone $query)->orderByDesc('year')->pluck('year');
            $resolvedYear ??= $years->first();
            $snapshot = $resolvedYear === null
                ? null
                : $query->where('year', $resolvedYear)->with('goalScores')->first();
        }

        $scores = $snapshot?->goalScores->keyBy('goal_number') ?? collect();
        $goals = collect(SdgsGoals::presentation())
            ->map(fn (array $goal) => [
                ...$goal,
                'score' => $scores->has($goal['number']) ? (float) $scores->get($goal['number'])->score : null,
                'available' => $scores->has($goal['number']),
            ])
            ->values();

        return [
            'years' => $years,
            'resolved_year' => $resolvedYear === null ? null : (int) $resolvedYear,
            'overall_score' => $snapshot ? (float) $snapshot->overall_score : null,
            'source' => $snapshot?->source,
            'score_mode' => $snapshot?->score_mode ?? VillageSdgsScore::SCORE_MODE_LEGACY_UNVERIFIED,
            'authority' => $snapshot?->authority,
            'official_reference' => $snapshot?->official_reference,
            'goals' => $goals,
        ];
    }

    private function publishedApbdesQuery(?Village $village): Builder
    {
        return VillageApbdesItem::query()
            ->when(Schema::hasColumn('village_apbdes_items', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function resolveApbdesDataset(?Village $village, int $requestedYear = 0): array
    {
        if (! Schema::hasTable('village_apbdes_items')) {
            return [
                'years' => collect(),
                'selected_year' => null,
                'items' => collect(),
                'summary' => ['pendapatan' => 0, 'belanja' => 0, 'pembiayaan' => 0],
            ];
        }

        $years = $this->publishedApbdesQuery($village)
            ->select('fiscal_year')
            ->distinct()
            ->orderByDesc('fiscal_year')
            ->pluck('fiscal_year');

        $selectedYear = $requestedYear > 0 ? $requestedYear : (int) ($years->first() ?? 0);
        $items = $selectedYear > 0
            ? $this->publishedApbdesQuery($village)
                ->where('fiscal_year', $selectedYear)
                ->orderBy('type')
                ->orderBy('sort_order')
                ->get()
            : collect();

        return [
            'years' => $years,
            'selected_year' => $selectedYear > 0 ? $selectedYear : null,
            'items' => $items,
            'summary' => [
                'pendapatan' => (int) $items->where('type', 'pendapatan')->sum('amount'),
                'belanja' => (int) $items->where('type', 'belanja')->sum('amount'),
                'pembiayaan' => (int) $items->where('type', 'pembiayaan')->sum('amount'),
            ],
        ];
    }

    private function publishedApbdesDocumentQuery(?Village $village): Builder
    {
        return VillageApbdesDocument::query()
            ->when(Schema::hasColumn('village_apbdes_documents', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedOtherInfographicQuery(?Village $village): Builder
    {
        return VillageInfographicItem::query()
            ->when(Schema::hasColumn('village_infographic_items', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedTransparencyQuery(?Village $village): Builder
    {
        return VillageTransparencyItem::query()
            ->when(Schema::hasColumn('village_transparency_items', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function publishedTransparencyDocumentQuery(?Village $village): Builder
    {
        return VillageTransparencyDocument::query()
            ->when(Schema::hasColumn('village_transparency_documents', 'is_published'), fn (Builder $query) => $query->where('is_published', true))
            ->when($village, fn (Builder $query) => $query->where('village_id', $village->id));
    }

    private function emptyPaginator(): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, 10);
    }

    private function frontendModuleStates(): array
    {
        return [
            'services' => ModuleManager::isEnabled('services'),
            'complaints' => ModuleManager::isEnabled('complaints'),
            'news' => ModuleManager::isEnabled('news'),
            'agendas' => ModuleManager::isEnabled('agendas'),
            'announcements' => ModuleManager::isEnabled('announcements'),
            'galleries' => ModuleManager::isEnabled('galleries'),
            'transparency' => ModuleManager::isEnabled('transparency'),
            'infographics' => ModuleManager::isEnabled('infographics'),
            'profile' => ModuleManager::isEnabled('profile'),
            'regulations' => ModuleManager::isEnabled('regulations'),
        ];
    }

    private function buildInfographicGovernanceMeta(?Village $village): array
    {
        $villageId = $village?->id;
        $sources = [
            'Data profil desa (master)' => 'Tabel villages',
            'Data aset desa dan fasilitas' => 'Tabel village_assets',
            'Data penduduk tahunan' => 'Tabel village_populations',
            'Data statistik kategori penduduk' => 'Tabel village_population_stats',
            'Data APBDes' => 'Tabel village_apbdes_items',
            'Data infografis lainnya' => 'Tabel village_infographic_items',
            'Data luas wilayah menurut penggunaan' => 'Tabel village_land_use_areas',
        ];

        $latestUpdates = collect([
            $this->latestPublishedTableUpdate('villages', $villageId),
            $this->latestPublishedTableUpdate('village_assets', $villageId, 'is_published'),
            $this->latestPublishedTableUpdate('village_populations', $villageId, 'is_published'),
            $this->latestPublishedTableUpdate('village_population_stats', $villageId, 'is_published'),
            $this->latestPublishedTableUpdate('village_apbdes_items', $villageId, 'is_published'),
            $this->latestPublishedTableUpdate('village_infographic_items', $villageId, 'is_published'),
            $this->latestPublishedTableUpdate('village_land_use_areas', $villageId, 'is_published'),
        ])->filter();

        $lastUpdate = $latestUpdates->isNotEmpty() ? Carbon::parse($latestUpdates->max()) : null;

        return [
            'sources' => $sources,
            'period' => 'Periode mengikuti tahun data pada masing-masing tab.',
            'last_update' => $lastUpdate?->translatedFormat('d F Y, H:i').' WITA',
            'owner' => $village?->name ? "Pemerintah {$village->name}" : 'Pemerintah Desa',
            'note' => 'Mengacu prinsip Satu Data Indonesia (Perpres 39/2019), SPBE (Perpres 95/2018), dan keterbukaan informasi publik (UU 14/2008).',
        ];
    }

    private function latestPublishedTableUpdate(string $table, ?int $villageId, ?string $publishedColumn = null): ?string
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'updated_at')) {
            return null;
        }

        $query = \Illuminate\Support\Facades\DB::table($table);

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

    private function generateServiceTicketCode(): string
    {
        do {
            $ticket = 'LYN-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (ServiceRequest::query()->where('ticket_code', $ticket)->exists());

        return $ticket;
    }

    private function generateServicePublicToken(): string
    {
        do {
            $token = Str::random(40);
        } while (ServiceRequest::query()->where('public_token', $token)->exists());

        return $token;
    }

    private function generateComplaintTicketCode(): string
    {
        do {
            $ticket = 'ADU-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Complaint::query()->where('ticket_code', $ticket)->exists());

        return $ticket;
    }

    private function generateComplaintPublicToken(): string
    {
        do {
            $token = Str::random(40);
        } while (Complaint::query()->where('public_token', $token)->exists());

        return $token;
    }

    private function complaintCategories(): array
    {
        return [
            'infrastruktur' => 'Infrastruktur',
            'kebersihan-lingkungan' => 'Kebersihan Lingkungan',
            'pelayanan-publik' => 'Pelayanan Publik',
            'keamanan-ketertiban' => 'Keamanan & Ketertiban',
            'sosial-kemasyarakatan' => 'Sosial Kemasyarakatan',
            'lainnya' => 'Lainnya',
        ];
    }

    private function resolveMonth(string $input): Carbon
    {
        try {
            return $input !== ''
                ? Carbon::createFromFormat('Y-m', $input)->startOfMonth()
                : now()->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    private function resolveDay(string $input): ?Carbon
    {
        try {
            return $input !== '' ? Carbon::createFromFormat('Y-m-d', $input)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function buildAgendaCalendar(?Village $village, Carbon $month): array
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $start = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $end = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $agendaByDate = $this->publishedAgendasQuery($village)
            ->whereNotNull('start_at')
            ->whereBetween('start_at', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->get()
            ->groupBy(fn (Agenda $agenda) => $agenda->start_at?->toDateString());

        $weeks = [];
        $cursor = $start->copy();

        while ($cursor <= $end) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $dateKey = $cursor->toDateString();
                $items = $agendaByDate->get($dateKey, collect());
                $week[] = [
                    'date' => $cursor->copy(),
                    'in_month' => $cursor->isSameMonth($month),
                    'count' => $items->count(),
                    'first_title' => $items->first()?->title,
                ];
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return $weeks;
    }
}
