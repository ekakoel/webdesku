<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InfographicsXlsxExporter
{
    public function download(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report): void {
            $spreadsheet = new Spreadsheet;
            $spreadsheet->getProperties()
                ->setTitle('Data Desa')
                ->setSubject('Laporan Infografis Desa')
                ->setCreator('Webdesku');

            foreach ($report['sections'] as $index => $section) {
                $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
                $sheet->setTitle($section['sheet']);
                $this->writeSection($sheet, $section, $report);
            }

            $spreadsheet->setActiveSheetIndex(0);
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function writeSection($sheet, array $section, array $report): void
    {
        $sheet->setShowGridlines(false);
        $sheet->freezePane('A5');
        $this->setCellValue($sheet, 'A1', 'DATA DESA');
        $this->setCellValue($sheet, 'A2', $report['village']?->name ?? 'Pemerintah Desa');
        $this->setCellValue($sheet, 'A3', $section['title']);
        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');
        $sheet->mergeCells('A3:F3');
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('A2:F2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '2F75B5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('A3:F3')->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '5B9BD5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = 5;
        foreach ($section['tables'] as $table) {
            $columnCount = max(1, count($table['headers']));
            $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
            $this->setCellValue($sheet, "A{$row}", $table['title']);
            $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
            $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '4472C4']],
            ]);
            $row++;

            foreach ($table['headers'] as $column => $header) {
                $this->setCellValue($sheet, Coordinate::stringFromColumnIndex($column + 1).$row, $header);
            }
            $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '70AD47']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
            ]);
            $row++;

            if ($table['rows'] === []) {
                $this->setCellValue($sheet, "A{$row}", 'Data belum tersedia untuk pilihan ini.');
                $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
                $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getFont()->setItalic(true);
                $row += 2;

                continue;
            }

            $firstDataRow = $row;
            foreach ($table['rows'] as $values) {
                foreach ($values as $column => $value) {
                    $this->setCellValue($sheet, Coordinate::stringFromColumnIndex($column + 1).$row, $value);
                }
                $row++;
            }
            $lastDataRow = $row - 1;
            $sheet->getStyle("A{$firstDataRow}:{$lastColumn}{$lastDataRow}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9E2F3']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            ]);
            foreach ($table['currency_columns'] as $column) {
                $letter = Coordinate::stringFromColumnIndex($column);
                $sheet->getStyle("{$letter}{$firstDataRow}:{$letter}{$lastDataRow}")
                    ->getNumberFormat()
                    ->setFormatCode('[$Rp-421] #,##0;[Red]-[$Rp-421] #,##0');
            }
            $row++;
        }

        $highestColumn = $sheet->getHighestColumn();
        foreach (range('A', $highestColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getColumnDimension('A')->setWidth(26);
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.3)->setRight(0.3);
    }

    private function setCellValue($sheet, string $coordinate, mixed $value): void
    {
        $value = $value === null || $value === '' ? '—' : $value;

        if (is_string($value) && preg_match('/^[=+\-@]/', $value) === 1) {
            $sheet->setCellValueExplicit($coordinate, $value, DataType::TYPE_STRING);

            return;
        }

        $sheet->setCellValue($coordinate, $value);
    }
}
