<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Hyperlink;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LabaRugiExport
{
    private const ACCOUNTING_FORMAT = '"Rp"#,##0;[Red]("Rp"#,##0)';

    public function download(array $report): StreamedResponse
    {
        if (($report['displayLine'] ?? 'ALL') !== 'ALL') {
            return $this->downloadBusinessLineReport($report);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laba Rugi');
        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A1', 'Laporan Laba Rugi');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:B2');
        $sheet->setCellValue('A2', 'Periode: '.$report['period']);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->fromArray(['Chart of Accounts', 'Nominal'], null, 'A3');
        $sheet->getColumnDimension('A')->setWidth(72);
        $sheet->getColumnDimension('B')->setWidth(24);

        $lastRow = 3 + count($report['allRows']);
        $tableRange = 'A3:B'.$lastRow;
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FF111827');

        $sheet->getStyle('A3:B3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '111827']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FBAA19'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        foreach ($report['allRows'] as $index => $row) {
            $rowNumber = $index + 4;
            $labelCell = 'A'.$rowNumber;
            $amountCell = 'B'.$rowNumber;
            $sheet->setCellValue($labelCell, $row['label']);
            $sheet->getStyle($labelCell)->getAlignment()->setIndent(min((int) $row['depth'], 6));

            $fill = match ($row['type']) {
                'section' => 'D1D5DB',
                'group' => 'F3F4F6',
                'subtotal' => 'E5E7EB',
                'total', 'final' => 'D1D5DB',
                default => null,
            };
            if ($fill !== null) {
                $sheet->getStyle('A'.$rowNumber.':B'.$rowNumber)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $fill],
                    ],
                ]);
            }

            if ($row['amount'] === null) {
                continue;
            }

            $amount = (float) $row['amount'];
            $sheet->setCellValue($amountCell, $amount);
            $sheet->getStyle($amountCell)->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
            $sheet->getStyle($amountCell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            if ($amount < 0) {
                $sheet->getStyle($amountCell)->getFont()->setBold(true)->getColor()->setARGB('FFDC2626');
            }

            if (isset($row['account_id'])) {
                $sheet->getCell($amountCell)->setHyperlink(new Hyperlink(route('buku-kas.index', [
                    'coa_id' => $row['account_id'],
                    'start_date' => $report['tanggalMulai'],
                    'end_date' => $report['tanggalAkhir'],
                ])));
                $sheet->getStyle($amountCell)->getFont()->setUnderline(true);
            }
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'laba-rugi-'.$report['year'].'-'.str_pad((string) $report['month'], 2, '0', STR_PAD_LEFT).'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function downloadBusinessLineReport(array $report): StreamedResponse
    {
        $businessLine = $report['displayLine'];
        $businessLineName = $report['businessLines'][$businessLine];
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($businessLineName);
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'Laporan Laba Rugi - '.$businessLineName);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', 'Periode: '.$report['period']);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->fromArray(
            ['COA / Pos Anggaran', 'RAB Bulanan', 'Realisasi Periode', 'Sisa Anggaran', 'Persentase Riil'],
            null,
            'A3'
        );
        foreach (['A' => 46, 'B' => 22, 'C' => 22, 'D' => 22, 'E' => 18] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $lastRow = 3 + count($report['businessLineReport']['rows']);
        $sheet->getStyle('A3:E'.$lastRow)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FF111827');
        $sheet->getStyle('A3:E3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '111827']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FBAA19'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        foreach ($report['businessLineReport']['rows'] as $index => $row) {
            $rowNumber = $index + 4;
            $label = isset($row['kode_akun'])
                ? trim($row['kode_akun'].' - '.$row['label'])
                : $row['label'];
            $sheet->setCellValue('A'.$rowNumber, $label);
            $sheet->getStyle('A'.$rowNumber)->getAlignment()->setIndent(min((int) $row['depth'], 6));

            $fill = match ($row['type']) {
                'section' => 'D1D5DB',
                'group' => 'F3F4F6',
                'subtotal' => 'E5E7EB',
                'total', 'final' => 'D1D5DB',
                default => null,
            };
            if ($fill !== null) {
                $sheet->getStyle('A'.$rowNumber.':E'.$rowNumber)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $fill],
                    ],
                ]);
            }

            foreach (['budget' => 'B', 'actual' => 'C', 'remaining' => 'D'] as $key => $column) {
                if (! isset($row[$key])) {
                    continue;
                }

                $sheet->setCellValue($column.$rowNumber, (float) $row[$key]);
                $sheet->getStyle($column.$rowNumber)->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
                $sheet->getStyle($column.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                if ($row[$key] < 0) {
                    $sheet->getStyle($column.$rowNumber)->getFont()->setBold(true)->getColor()->setARGB('FFDC2626');
                }
            }
            if (isset($row['percentage'])) {
                $sheet->setCellValue('E'.$rowNumber, (float) $row['percentage']);
                $sheet->getStyle('E'.$rowNumber)->getNumberFormat()->setFormatCode('0.00"%"');
                $sheet->getStyle('E'.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            if (isset($row['account_id'])) {
                $sheet->getCell('C'.$rowNumber)->setHyperlink(new Hyperlink(route('buku-kas.index', [
                    'coa_id' => $row['account_id'],
                    'start_date' => $report['tanggalMulai'],
                    'end_date' => $report['tanggalAkhir'],
                ])));
                $sheet->getStyle('C'.$rowNumber)->getFont()->setUnderline(true);
            }
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'laba-rugi-'.strtolower($businessLine).'-'.$report['year'].'-'.str_pad((string) $report['month'], 2, '0', STR_PAD_LEFT).'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
