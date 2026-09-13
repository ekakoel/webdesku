<?php

namespace App\Services;

use App\Models\VillageApbdesItem;
use App\Models\VillageAsset;
use App\Models\VillageInfographicItem;
use App\Models\VillagePopulation;
use App\Models\VillagePopulationStat;
use App\Models\VillageSdgsScore;
use Illuminate\Support\Collection;

class InfographicsReportBuilder
{
    /**
     * Converts a prepared VillageInformationService payload into a presentation
     * structure shared by the XLSX exporter and the PDF view. This class never
     * queries the database.
     */
    public function build(array $data): array
    {
        $sections = [
            $this->dataSection($data),
            $this->geographySection($data['geography']),
            $this->populationSection($data['population']),
            $this->infrastructureSection($data['infrastructure']),
            $this->economySection($data['economy']),
            $this->governmentSection($data['government']),
            $this->healthSection($data['health']),
            $this->sdgsSection($data['sdgs']),
        ];

        return [
            'title' => 'Data Desa',
            'village' => $data['village'],
            'generated_at' => now(),
            'filters' => $data['filters'],
            'sections' => $sections,
        ];
    }

    private function dataSection(array $data): array
    {
        $village = $data['village'];
        $year = $data['filters']['year'];

        return $this->section('Data', 'Data Desa', [
            $this->table('Identitas Laporan', ['Keterangan', 'Nilai'], [
                ['Nama Desa', $village?->name],
                ['Alamat', $village?->address],
                ['Kecamatan', $village?->district],
                ['Kabupaten/Kota', $village?->city],
                ['Provinsi', $village?->province],
                ['Tahun filter', $year],
                ['Tanggal cetak', now()->translatedFormat('d F Y H:i')],
            ]),
            $this->table('Daftar Isi', ['Bagian', 'Keterangan'], [
                ['I. Geografi dan Iklim', 'Kondisi wilayah, penggunaan lahan, dan indikator iklim'],
                ['II. Kependudukan', 'Ringkasan dan statistik penduduk'],
                ['III. Infrastruktur', 'Sarana pendidikan, kesehatan, dan tempat ibadah'],
                ['IV. Ekonomi', 'Sarana ekonomi, JPS, dan koperasi'],
                ['V. Pemerintah Desa', 'Perangkat, APB Desa, dan produk hukum'],
                ['VI. Kesehatan', 'Indikator penyakit agregat'],
                ['SDGs Desa', 'Skor keseluruhan dan 18 Goals SDGs Desa'],
            ]),
        ]);
    }

    private function geographySection(array $geography): array
    {
        return $this->section('I. Geografi dan Iklim', 'I. Geografi dan Iklim', [
            $this->table('Kondisi Umum', ['Indikator', 'Nilai', 'Unit/Sumber'], [
                ['Luas wilayah', $geography['area_km2'], 'km²'],
                ['Dusun/Banjar aktif', $geography['hamlet_count'], 'dusun/banjar'],
                ['Koordinat', $this->coordinates($geography), null],
            ]),
            $this->table('Penggunaan Lahan', ['Penggunaan', 'Luas', 'Unit', 'Tahun'],
                $geography['land_use_items']->map(fn ($item) => [
                    $item->label,
                    $item->area_value,
                    $item->unit,
                    $geography['land_use_year'],
                ])->all()),
            $this->table('Indikator Geografi & Iklim', ['Indikator', 'Nilai', 'Unit', 'Tahun', 'Sumber'],
                $geography['climate_items']->map(fn (VillageInfographicItem $item) => [
                    $item->title,
                    $item->value,
                    $item->unit,
                    $item->year,
                    $item->source,
                ])->all()),
        ]);
    }

    private function populationSection(array $population): array
    {
        $series = $population['populations']
            ->filter(fn (VillagePopulation $item) => $population['selectedPopulationYear'] === null || $item->year === $population['selectedPopulationYear'])
            ->sortBy('year')
            ->values();
        $years = $series->pluck('year')->all();
        $yearRows = collect([
            ['Jumlah penduduk', $series->map(fn (VillagePopulation $item) => (int) $item->male + (int) $item->female)->all()],
            ['Laki-laki', $series->map(fn (VillagePopulation $item) => (int) $item->male)->all()],
            ['Perempuan', $series->map(fn (VillagePopulation $item) => (int) $item->female)->all()],
            ['Kepala keluarga', $series->map(fn (VillagePopulation $item) => (int) $item->households)->all()],
        ])->map(fn (array $row) => [$row[0], ...$row[1]])->all();
        $stats = $population['populationStatsByCategory'];

        return $this->section('II. Kependudukan', 'II. Kependudukan', [
            $this->table('Ringkasan Penduduk per Tahun', ['Uraian', ...$years], $yearRows, ['grouped_years' => true]),
            $this->statTable('Penduduk Menurut Agama/Kepercayaan', $stats->get(VillagePopulationStat::CATEGORY_AGAMA, collect()), $population['resolvedPopulationYear']),
            $this->statTable('Penduduk Menurut Pendidikan', $stats->get(VillagePopulationStat::CATEGORY_PENDIDIKAN, collect()), $population['resolvedPopulationYear']),
            $this->statTable('Penduduk Menurut Pekerjaan', $stats->get(VillagePopulationStat::CATEGORY_PEKERJAAN, collect()), $population['resolvedPopulationYear']),
            $this->statTable('Penduduk Menurut Kelompok Umur', $stats->get(VillagePopulationStat::CATEGORY_UMUR, collect()), $population['resolvedPopulationYear']),
            $this->segmentTable('Penduduk Menurut Dusun/Banjar', $population['populationDemographics']['hamlet'], $population['resolvedPopulationYear']),
            $this->segmentTable('Kewarganegaraan', $population['populationDemographics']['citizenship'], $population['resolvedPopulationYear']),
            $this->segmentTable('Suku/Etnis', $population['populationDemographics']['ethnicity'], $population['resolvedPopulationYear']),
            $this->table('Kepala Keluarga Menurut Jenis Kelamin', ['Jenis Kelamin', 'Jumlah', 'Tahun'], $this->householdRows($population)),
        ]);
    }

    private function infrastructureSection(array $infrastructure): array
    {
        return $this->section('III. Infrastruktur', 'III. Infrastruktur', collect($infrastructure)
            ->map(fn (array $section) => $this->table($section['label'], ['Nama Fasilitas', 'Jenis', 'Subkategori', 'Alamat'],
                $section['items']->map(fn (VillageAsset $item) => [
                    $item->name,
                    $item->typeLabel(),
                    $item->subcategory,
                    $item->address,
                ])->all()))
            ->values()
            ->all());
    }

    private function economySection(array $economy): array
    {
        return $this->section('IV. Ekonomi', 'IV. Ekonomi', [
            $this->table('Sarana Ekonomi', ['Nama', 'Jenis', 'Subkategori', 'Alamat'], $economy['facilities']
                ->map(fn (VillageAsset $item) => [$item->name, $item->typeLabel(), $item->subcategory, $item->address])->all()),
            $this->indicatorTable('Jaring Pengaman Sosial (JPS)', $economy['jps_items'], $economy['resolved_year']),
            $this->indicatorTable('Koperasi Menurut Jenis', $economy['cooperative_items'], $economy['resolved_year']),
        ]);
    }

    private function governmentSection(array $government): array
    {
        return $this->section('V. Pemerintah Desa', 'V. Pemerintah Desa', [
            $this->table('Perangkat Desa', ['Nama', 'Jabatan', 'Unit'], $government['officials']
                ->map(fn ($item) => [$item->name, $item->position, $item->unit])->all()),
            $this->table('APB Desa', ['Jenis', 'Komponen', 'Nilai', 'Tahun'], $government['apbdes_items']
                ->map(fn (VillageApbdesItem $item) => [$item->typeLabel(), $item->category, $item->amount, $item->fiscal_year])->all(), ['currency_columns' => [3]]),
            $this->table('Ringkasan APB Desa', ['Jenis', 'Nilai', 'Tahun'], [
                ['Pendapatan', $government['apbdes_summary']['pendapatan'], $government['apbdes_year']],
                ['Belanja', $government['apbdes_summary']['belanja'], $government['apbdes_year']],
                ['Pembiayaan', $government['apbdes_summary']['pembiayaan'], $government['apbdes_year']],
            ], ['currency_columns' => [2]]),
            $this->table('Produk Hukum', ['Judul', 'Tanggal Publikasi'], $government['regulations']
                ->map(fn ($item) => [$item->title, $item->published_at?->translatedFormat('d M Y')])->all()),
        ]);
    }

    private function healthSection(array $health): array
    {
        return $this->section('VI. Kesehatan', 'VI. Kesehatan', [
            $this->table('Indikator Penyakit', ['Jenis Penyakit', 'Jumlah', 'Unit', 'Tahun', 'Sumber'], collect($health['items'])
                ->map(fn (array $item) => [$item['title'], $item['value'], $item['unit'], $health['resolved_year'], $item['source']])->all()),
        ]);
    }

    private function sdgsSection(array $sdgs): array
    {
        $provenance = match ($sdgs['score_mode']) {
            VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT => 'Data Resmi Pemerintah',
            VillageSdgsScore::SCORE_MODE_CALCULATED => 'Hasil Perhitungan Data Desa',
            default => 'Data tercatat / belum terverifikasi',
        };

        return $this->section('SDGs Desa', 'SDGs Desa', [
            $this->table('Skor SDGs Desa', ['Indikator', 'Nilai'], [
                ['Tahun', $sdgs['resolved_year']],
                ['Skor keseluruhan', $sdgs['overall_score']],
                ['Provenance', $provenance],
                ['Otoritas', $sdgs['authority']],
                ['Referensi resmi', $sdgs['official_reference']],
                ['Sumber data', $sdgs['source']],
            ]),
            $this->table('Skor 18 Goals SDGs Desa', ['Goal', 'Nama Goal', 'Skor', 'Status'], $sdgs['goals']
                ->map(fn (array $goal) => ['Goal '.$goal['number'], $goal['name'], $goal['score'], $goal['available'] ? 'Tersedia' : 'Belum tersedia'])
                ->all()),
        ]);
    }

    private function statTable(string $title, Collection $items, ?int $year): array
    {
        return $this->table($title, ['Kategori', 'Jumlah', 'Tahun', 'Sumber'], $items
            ->map(fn (VillagePopulationStat $item) => [$item->label, $item->value, $year, $item->source])->all());
    }

    private function segmentTable(string $title, Collection $items, ?int $year): array
    {
        return $this->table($title, ['Kategori', 'Laki-laki', 'Perempuan', 'Total', 'Tahun'], $items
            ->map(fn (array $item) => [$item['label'], $item['male'], $item['female'], $item['total'], $year])->all());
    }

    private function indicatorTable(string $title, Collection $items, ?int $year): array
    {
        return $this->table($title, ['Jenis', 'Jumlah', 'Unit', 'Tahun', 'Sumber'], $items
            ->map(fn (VillageInfographicItem $item) => [$item->title, $item->value, $item->unit, $year, $item->source])->all());
    }

    private function householdRows(array $population): array
    {
        if (! $population['householdHeadGender']['available']) {
            return [];
        }

        return [
            ['Laki-laki', $population['householdHeadGender']['male'], $population['resolvedPopulationYear']],
            ['Perempuan', $population['householdHeadGender']['female'], $population['resolvedPopulationYear']],
            ['Total', $population['householdHeadGender']['total'], $population['resolvedPopulationYear']],
        ];
    }

    private function coordinates(array $geography): ?string
    {
        if ($geography['latitude'] === null || $geography['longitude'] === null) {
            return null;
        }

        return $geography['latitude'].', '.$geography['longitude'];
    }

    private function section(string $sheet, string $title, array $tables): array
    {
        return compact('sheet', 'title', 'tables');
    }

    private function table(string $title, array $headers, array $rows, array $options = []): array
    {
        return [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'currency_columns' => $options['currency_columns'] ?? [],
            'grouped_years' => $options['grouped_years'] ?? false,
        ];
    }
}
