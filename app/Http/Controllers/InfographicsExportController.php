<?php

namespace App\Http\Controllers;

use App\Models\Village;
use App\Services\InfographicsReportBuilder;
use App\Services\InfographicsXlsxExporter;
use App\Services\VillageInformationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class InfographicsExportController extends Controller
{
    public function pdf(
        Request $request,
        VillageInformationService $villageInformationService,
        InfographicsReportBuilder $reportBuilder,
    ) {
        $report = $this->report($request, $villageInformationService, $reportBuilder);

        return Pdf::loadView('web.infographics.report-pdf', compact('report'))
            ->setPaper('a4', 'landscape')
            ->download($this->filename($report, 'pdf'));
    }

    public function excel(
        Request $request,
        VillageInformationService $villageInformationService,
        InfographicsReportBuilder $reportBuilder,
        InfographicsXlsxExporter $xlsxExporter,
    ) {
        $report = $this->report($request, $villageInformationService, $reportBuilder);

        return $xlsxExporter->download($report, $this->filename($report, 'xlsx'));
    }

    private function report(
        Request $request,
        VillageInformationService $villageInformationService,
        InfographicsReportBuilder $reportBuilder,
    ): array {
        return $reportBuilder->build(
            $villageInformationService->buildReportData($this->currentVillage(), $request->only(['type', 'q', 'year'])),
        );
    }

    private function currentVillage(): ?Village
    {
        return app()->bound('currentVillage') ? app('currentVillage') : Village::query()->first();
    }

    private function filename(array $report, string $extension): string
    {
        $suffix = $report['filters']['year'] ? '-'.$report['filters']['year'] : '';

        return 'infografis-data-desa'.$suffix.'.'.$extension;
    }
}
