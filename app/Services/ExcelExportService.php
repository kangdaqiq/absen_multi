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

class ExcelExportService
{
    /**
     * Build a styled Excel (.xlsx) spreadsheet and stream it as a download response.
     *
     * @param  string  $sheetTitle   Worksheet tab title (max 31 chars)
     * @param  string  $title        Document main title (row 1)
     * @param  string  $subtitle     Document subtitle (row 2)
     * @param  array<int, string>  $headers     Ordered column header labels
     * @param  array<int, array<int, mixed>>  $rows  Ordered row value arrays
     * @param  string  $fileName     Download filename (.xlsx)
     * @param  array<int, int>  $stringCols  1-based column indexes to force as string
     * @param  array<int, int>  $centerCols  1-based column indexes to center-align
     */
    public function streamDownload(
        string $sheetTitle,
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        string $fileName,
        array $stringCols = [],
        array $centerCols = [1]
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        $colCount = max(1, count($headers));
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        // Title & Subtitle
        $sheet->setCellValue('A1', $title);
        if ($colCount > 1) {
            $sheet->mergeCells("A1:{$lastCol}1");
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF1E293B');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', $subtitle);
        if ($colCount > 1) {
            $sheet->mergeCells("A2:{$lastCol}2");
        }
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF64748B');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Row (Row 4)
        foreach ($headers as $idx => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}4", $label);
        }

        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['argb' => 'FFFFFFFF'],
                'size'  => 11,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF3C50E0'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(28);

        $stringLookup = array_flip($stringCols);
        $centerLookup = array_flip($centerCols);

        // Data Rows
        $rowNum = 5;
        foreach ($rows as $rowValues) {
            foreach ($rowValues as $colIdx => $value) {
                $oneBased = $colIdx + 1;
                $colLetter = Coordinate::stringFromColumnIndex($oneBased);
                $cellCoord = "{$colLetter}{$rowNum}";

                if (isset($stringLookup[$oneBased])) {
                    $sheet->setCellValueExplicit($cellCoord, (string) $value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($cellCoord, $value);
                }

                if (isset($centerLookup[$oneBased])) {
                    $sheet->getStyle($cellCoord)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            }

            if ($rowNum % 2 === 0) {
                $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('FFF8FAFC');
            }

            $sheet->getRowDimension($rowNum)->setRowHeight(22);
            $rowNum++;
        }

        $lastRow = max(4, $rowNum - 1);
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB('FFCBD5E1');

        for ($c = 1; $c <= $colCount; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
