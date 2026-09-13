<?php

namespace Tests\Feature;

use App\Models\Village;
use App\Models\VillageInfographicItem;
use App\Models\VillagePopulation;
use App\Models\VillageSdgsGoalScore;
use App\Models\VillageSdgsScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class InfographicsExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_export_is_a_loadable_xlsx_workbook_with_required_sheets_and_layout(): void
    {
        $this->createVillage('desa-utama');

        $response = $this->get('/infografis/excel');

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition', 'attachment; filename=infografis-data-desa.xlsx');

        $workbook = $this->workbook($response->streamedContent());

        $this->assertSame([
            'Data',
            'I. Geografi dan Iklim',
            'II. Kependudukan',
            'III. Infrastruktur',
            'IV. Ekonomi',
            'V. Pemerintah Desa',
            'VI. Kesehatan',
            'SDGs Desa',
        ], $workbook->getSheetNames());
        $this->assertSame('DATA DESA', $workbook->getSheetByName('Data')->getCell('A1')->getValue());
        $this->assertContains('A1:F1', $workbook->getSheetByName('Data')->getMergeCells());
        $this->assertSame('1F4E78', $workbook->getSheetByName('Data')->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertContains('Belum tersedia', $this->workbookValues($workbook));
        $this->assertNoFormulas($workbook);
    }

    public function test_complete_report_uses_published_current_village_facts_and_preserves_population_history_and_sdgs_provenance(): void
    {
        $village = $this->createVillage('desa-utama');
        $otherVillage = $this->createVillage('desa-lain');
        $this->population($village, 2025, 111, 112);
        $this->population($village, 2026, 200, 201);
        $this->snapshot($village, 2026, 54.76, [1 => 55.27], [
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'authority' => 'Kementerian Desa',
            'official_reference' => 'SID Tahun 2026',
        ]);
        $this->indicator($village, 'kesehatan_penyakit', 'DBD Publik', '12', true, 'CATATAN-RAHASIA');
        $this->indicator($village, 'kesehatan_penyakit', 'Draf', '99', false);
        $this->indicator($otherVillage, 'kesehatan_penyakit', 'Desa Lain', '88', true);

        $workbook = $this->workbook($this->get('/infografis/excel')->streamedContent());
        $values = $this->workbookValues($workbook);

        $this->assertContains('2025', $values);
        $this->assertContains('2026', $values);
        $this->assertContains('111', $values);
        $this->assertContains('201', $values);
        $this->assertContains('DBD Publik', $values);
        $this->assertContains('Kementerian Desa', $values);
        $this->assertContains('SID Tahun 2026', $values);
        $this->assertContains('55.27', $values);
        $this->assertContains('Belum tersedia', $values);
        $this->assertNotContains('CATATAN-RAHASIA', $values);
        $this->assertNotContains('Draf', $values);
        $this->assertNotContains('Desa Lain', $values);
        $this->assertNoFormulas($workbook);
    }

    public function test_year_constrained_report_does_not_fall_back_to_a_different_population_or_sdgs_snapshot(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->population($village, 2026, 120, 130);
        $this->snapshot($village, 2026, 54.76, [1 => 55.27]);

        $response = $this->get('/infografis/excel?year=2025');
        $response->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=infografis-data-desa-2025.xlsx');
        $values = $this->workbookValues($this->workbook($response->streamedContent()));

        $this->assertNotContains('120', $values);
        $this->assertNotContains('54.76', $values);
        $this->assertContains('Data belum tersedia untuk pilihan ini.', $values);
    }

    public function test_xlsx_treats_user_controlled_formula_like_text_as_text_while_preserving_numeric_facts(): void
    {
        $village = $this->createVillage('desa-utama');
        $this->indicator($village, 'kesehatan_penyakit', '=HYPERLINK("https://invalid")', '12', true, null, '@Sumber Uji');
        $this->snapshot($village, 2026, 0, [1 => 0], [
            'score_mode' => VillageSdgsScore::SCORE_MODE_OFFICIAL_IMPORT,
            'authority' => '+Otoritas Uji',
            'official_reference' => '=Referensi Uji',
            'source' => '@Sumber SDGs',
        ]);

        $workbook = $this->workbook($this->get('/infografis/excel')->streamedContent());
        $values = $this->workbookValues($workbook);

        $this->assertContains('=HYPERLINK("https://invalid")', $values);
        $this->assertContains('@Sumber Uji', $values);
        $this->assertContains('+Otoritas Uji', $values);
        $this->assertContains('=Referensi Uji', $values);
        $this->assertSame(12.0, $workbook->getSheetByName('VI. Kesehatan')->getCell('B7')->getValue());
        $this->assertNoFormulas($workbook);
    }

    public function test_pdf_is_a_complete_report_built_from_the_same_section_structure(): void
    {
        $this->createVillage('desa-utama');

        $response = $this->get('/infografis/pdf');

        $response->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=infografis-data-desa.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = view('web.infographics.report-pdf', [
            'report' => app(\App\Services\InfographicsReportBuilder::class)->build(
                app(\App\Services\VillageInformationService::class)->buildReportData(Village::query()->first()),
            ),
        ])->render();
        foreach (['I. Geografi dan Iklim', 'II. Kependudukan', 'III. Infrastruktur', 'IV. Ekonomi', 'V. Pemerintah Desa', 'VI. Kesehatan', 'SDGs Desa'] as $section) {
            $this->assertStringContainsString($section, $html);
        }
    }

    private function workbook(string $contents): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'webdesku-xlsx-'.bin2hex(random_bytes(8)).'.xlsx';
        file_put_contents($path, $contents);

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    private function workbookValues(\PhpOffice\PhpSpreadsheet\Spreadsheet $workbook): array
    {
        $values = [];
        foreach ($workbook->getAllSheets() as $sheet) {
            foreach ($sheet->toArray(null, true, true, false) as $row) {
                foreach ($row as $value) {
                    if ($value !== null) {
                        $values[] = $value;
                    }
                }
            }
        }

        return $values;
    }

    private function assertNoFormulas(\PhpOffice\PhpSpreadsheet\Spreadsheet $workbook): void
    {
        foreach ($workbook->getAllSheets() as $sheet) {
            foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
                $this->assertFalse($sheet->getCell($coordinate)->isFormula());
            }
        }
    }

    private function createVillage(string $slug): Village
    {
        return Village::query()->create([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji No. 1',
        ]);
    }

    private function population(Village $village, int $year, int $male, int $female): void
    {
        VillagePopulation::query()->create([
            'village_id' => $village->id,
            'year' => $year,
            'male' => $male,
            'female' => $female,
            'households' => 50,
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    private function indicator(
        Village $village,
        string $category,
        string $title,
        string $value,
        bool $published,
        ?string $notes = null,
        string $source = 'Pemerintah Desa',
    ): void {
        VillageInfographicItem::query()->create([
            'village_id' => $village->id,
            'category' => $category,
            'year' => 2026,
            'title' => $title,
            'value' => $value,
            'unit' => 'kasus',
            'source' => $source,
            'notes' => $notes,
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }

    private function snapshot(Village $village, int $year, float $overall, array $goals, array $attributes = []): VillageSdgsScore
    {
        $snapshot = VillageSdgsScore::query()->create([
            'village_id' => $village->id,
            'year' => $year,
            'overall_score' => $overall,
            'is_published' => true,
            'published_at' => now(),
            ...$attributes,
        ]);

        foreach ($goals as $number => $score) {
            VillageSdgsGoalScore::query()->create([
                'village_sdgs_score_id' => $snapshot->id,
                'goal_number' => $number,
                'score' => $score,
            ]);
        }

        return $snapshot;
    }
}
