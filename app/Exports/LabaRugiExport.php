<?php

namespace App\Exports;

use LogicException;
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

        }

        $this->applyGeneralFormulas($sheet, $report['allRows']);
        $this->addMonthlySummarySheet($spreadsheet, $report);

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $this->filename($report), [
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
            ['COA / Pos Anggaran', 'RAB Periode (Bulan Penuh)', 'Realisasi Periode', 'Sisa Anggaran', 'Persentase Riil'],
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
        $lineDetailRows = [];
        $lineSubtotalRows = [];
        $currentSection = null;
        $currentGroup = null;
        $groupDetailRows = [];
        foreach ($report['businessLineReport']['rows'] as $index => $row) {
            $rowNumber = $index + 4;
            $label = isset($row['kode_akun'])
                ? trim($row['kode_akun'].' - '.$row['label'])
                : $row['label'];
            $sheet->setCellValue('A'.$rowNumber, $label);
            $sheet->getStyle('A'.$rowNumber)->getAlignment()->setIndent(min((int) $row['depth'], 6));
            if ($row['type'] === 'section') {
                $currentSection = $row['label'];
                $currentGroup = null;
                $groupDetailRows = [];
            } elseif ($row['type'] === 'group') {
                $currentGroup = $row['label'];
                $groupDetailRows = [];
            }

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

            foreach (['budget' => 'B', 'actual' => 'C'] as $key => $column) {
                if (! isset($row[$key])) {
                    continue;
                }

                $sheet->setCellValue($column.$rowNumber, (float) $row[$key]);
                $sheet->getStyle($column.$rowNumber)->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
                $sheet->getStyle($column.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                if ($row['type'] === 'detail') {
                    $fill = $column === 'B' ? 'F3E8FF' : 'FCE7F3';
                    $sheet->getStyle($column.$rowNumber)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB($fill);
                }

                if ($row[$key] < 0) {
                    $sheet->getStyle($column.$rowNumber)->getFont()->setBold(true)->getColor()->setARGB('FFDC2626');
                }
            }
            if (isset($row['budget'], $row['actual'])) {
                $sheet->setCellValue('D'.$rowNumber, '=ROUND(B'.$rowNumber.'-C'.$rowNumber.',2)');
                $sheet->getStyle('D'.$rowNumber)->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
                $sheet->getStyle('D'.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                if ($row['type'] === 'detail') {
                    $sheet->setCellValue('E'.$rowNumber, '=IF(B'.$rowNumber.'=0,"-",ROUND(IFERROR(C'.$rowNumber.'/B'.$rowNumber.'*100,0),2))');
                    if ($currentSection === 'PENDAPATAN') {
                        $lineDetailRows['income'][] = $rowNumber;
                    } elseif ($currentGroup !== null) {
                        $groupDetailRows[] = $rowNumber;
                    }
                } elseif ($row['type'] === 'subtotal') {
                    $key = $currentGroup === null ? 'income' : $currentGroup;
                    $this->setSumFormula($sheet, 'B'.$rowNumber, 'B', $key === 'income' ? ($lineDetailRows['income'] ?? []) : $groupDetailRows);
                    $this->setSumFormula($sheet, 'C'.$rowNumber, 'C', $key === 'income' ? ($lineDetailRows['income'] ?? []) : $groupDetailRows);
                    $lineSubtotalRows[$key] = $rowNumber;
                    $currentGroup = null;
                    $groupDetailRows = [];
                } elseif ($row['type'] === 'total') {
                    $expenseSubtotalRows = array_values(array_filter(
                        $lineSubtotalRows,
                        fn (string|int $key) => $key !== 'income',
                        ARRAY_FILTER_USE_KEY
                    ));
                    $this->setSumFormula($sheet, 'B'.$rowNumber, 'B', $expenseSubtotalRows);
                    $this->setSumFormula($sheet, 'C'.$rowNumber, 'C', $expenseSubtotalRows);
                } elseif ($row['type'] === 'final') {
                    $incomeRow = $lineSubtotalRows['income'] ?? null;
                    $expenseRow = $lineSubtotalRows['TOTAL BIAYA'] ?? null;
                    if ($incomeRow === null || $expenseRow === null) {
                        throw new LogicException('Laba Rugi lini usaha tidak memiliki subtotal pendapatan atau biaya.');
                    }
                    $sheet->setCellValue('B'.$rowNumber, '=ROUND(B'.$incomeRow.'-B'.$expenseRow.',2)');
                    $sheet->setCellValue('C'.$rowNumber, '=ROUND(C'.$incomeRow.'-C'.$expenseRow.',2)');
                }
                $sheet->setCellValue('E'.$rowNumber, '=IF(B'.$rowNumber.'=0,"-",ROUND(IFERROR(C'.$rowNumber.'/B'.$rowNumber.'*100,0),2))');
                $sheet->getStyle('E'.$rowNumber)->getNumberFormat()->setFormatCode('0.00"%"');
                $sheet->getStyle('E'.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            if ($row['type'] === 'total') {
                $lineSubtotalRows['TOTAL BIAYA'] = $rowNumber;
            }
        }

        $this->addMonthlySummarySheet($spreadsheet, $report);

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $this->filename($report, strtolower($businessLine)), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function addMonthlySummarySheet(Spreadsheet $spreadsheet, array $report): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Ringkasan Bulanan');
        $isBusinessLine = ($report['displayLine'] ?? 'ALL') !== 'ALL';
        $headers = $isBusinessLine
            ? ['Bulan', 'Tanggal Aktual', 'RAB Pendapatan', 'Realisasi Pendapatan', 'RAB Pengeluaran', 'Realisasi Pengeluaran', 'Laba / Rugi']
            : ['Bulan', 'Tanggal Aktual', 'Pendapatan', 'Harga Pokok', 'Beban Operasional', 'Pendapatan Nonoperasional', 'Beban Nonoperasional', 'Pajak', 'Laba / Rugi Bersih'];
        $lastColumn = $isBusinessLine ? 'G' : 'I';
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'RINGKASAN BULANAN - '.$report['period']);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->fromArray([$headers], null, 'A3');
        $row = 4;

        foreach ($report['monthlySummary'] as $monthSummary) {
            if ($isBusinessLine) {
                $sheet->fromArray([[
                    $monthSummary['label'],
                    $monthSummary['datesLong'] ?? $monthSummary['dates'],
                    $monthSummary['income_budget'],
                    $monthSummary['income_actual'],
                    $monthSummary['expense_budget'],
                    $monthSummary['expense_actual'],
                    $monthSummary['profit_loss_actual'],
                ]], null, 'A'.$row);
            } else {
                $totals = $monthSummary['totals'];
                $sheet->fromArray([[
                    $monthSummary['label'],
                    $monthSummary['datesLong'] ?? $monthSummary['dates'],
                    $totals['revenue'],
                    $totals['cost_of_sales'],
                    $totals['operating_expenses'],
                    $totals['other_income'],
                    $totals['other_expenses'],
                    $totals['tax'],
                    $totals['net_income'],
                ]], null, 'A'.$row);
            }
            $row++;
        }

        if ($isBusinessLine) {
            $totals = $report['businessLineReport']['totals'];
            $sheet->fromArray([[
                'TOTAL AKUMULASI PERIODE',
                '',
                $totals['income_budget'],
                $totals['income_actual'],
                $totals['expense_budget'],
                $totals['expense_actual'],
                $totals['profit_loss_actual'],
            ]], null, 'A'.$row);
            $amountRange = 'C4:G'.$row;
            $lastMonthRow = $row - 1;
            for ($monthRow = 4; $monthRow < $row; $monthRow++) {
                $sheet->setCellValue('G'.$monthRow, '=ROUND(D'.$monthRow.'-F'.$monthRow.',2)');
            }
            foreach (['C', 'D', 'E', 'F'] as $column) {
                $this->setRangeSumFormula($sheet, $column.$row, $column, 4, $lastMonthRow);
            }
            $this->setRangeSumFormula($sheet, 'G'.$row, 'G', 4, $lastMonthRow);
        } else {
            $totals = $report['totals'];
            $sheet->fromArray([[
                'TOTAL AKUMULASI PERIODE',
                '',
                $totals['revenue'],
                $totals['cost_of_sales'],
                $totals['operating_expenses'],
                $totals['other_income'],
                $totals['other_expenses'],
                $totals['tax'],
                $totals['net_income'],
            ]], null, 'A'.$row);
            $amountRange = 'C4:I'.$row;
            $lastMonthRow = $row - 1;
            for ($monthRow = 4; $monthRow < $row; $monthRow++) {
                $sheet->setCellValue('I'.$monthRow, '=ROUND(C'.$monthRow.'-D'.$monthRow.'-E'.$monthRow.'+F'.$monthRow.'-G'.$monthRow.'-H'.$monthRow.',2)');
            }
            foreach (range('C', 'H') as $column) {
                $this->setRangeSumFormula($sheet, $column.$row, $column, 4, $lastMonthRow);
            }
            $this->setRangeSumFormula($sheet, 'I'.$row, 'I', 4, $lastMonthRow);
        }

        $sheet->getStyle("A3:{$lastColumn}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastColumn}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBAA19');
        $sheet->getStyle("A3:{$lastColumn}{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($amountRange)->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getFont()->setBold(true);
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $spreadsheet->setActiveSheetIndex(0);
    }

    private function applyGeneralFormulas(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $rows): void
    {
        $sectionDetailRows = [];
        $currentSection = null;
        $afterEarningsBeforeTax = false;
        $taxRows = [];
        $rowNumbersByLabel = [];
        foreach ($rows as $index => $row) {
            $rowNumbersByLabel[$row['label']] = $index + 4;
        }

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 4;
            $amountCell = 'B'.$rowNumber;

            if ($row['type'] === 'section') {
                $currentSection = $row['label'];
                $sectionDetailRows = [];
            } elseif ($row['type'] === 'group') {
                $childRows = [];
                for ($childIndex = $index + 1; $childIndex < count($rows); $childIndex++) {
                    if ((int) $rows[$childIndex]['depth'] <= (int) $row['depth']) {
                        break;
                    }
                    if ((int) $rows[$childIndex]['depth'] === (int) $row['depth'] + 1
                        && $rows[$childIndex]['amount'] !== null) {
                        $childRows[] = $childIndex + 4;
                    }
                }
                $this->setSumFormula($sheet, $amountCell, 'B', $childRows);
            } elseif ($row['type'] === 'detail') {
                if ($currentSection !== null) {
                    $sectionDetailRows[] = $rowNumber;
                }
                if ($afterEarningsBeforeTax) {
                    $taxRows[] = $rowNumber;
                }
            } elseif ($row['type'] === 'subtotal') {
                $this->setSumFormula($sheet, $amountCell, 'B', $sectionDetailRows);
                $currentSection = null;
                $sectionDetailRows = [];
            } elseif ($row['type'] === 'total') {
                $formula = match ($row['label']) {
                    'LABA / RUGI KOTOR (GROSS PROFIT)' => '=ROUND(B'.$this->requiredRowNumber($rowNumbersByLabel, 'TOTAL PENDAPATAN OPERASIONAL')
                        .'-B'.$this->requiredRowNumber($rowNumbersByLabel, 'TOTAL HARGA POKOK').',2)',
                    'LABA / RUGI OPERASIONAL (INCOME FROM OPERATION)' => '=ROUND(B'.$this->requiredRowNumber($rowNumbersByLabel, 'LABA / RUGI KOTOR (GROSS PROFIT)')
                        .'-B'.$this->requiredRowNumber($rowNumbersByLabel, 'TOTAL BEBAN OPERASIONAL').',2)',
                    'TOTAL PENDAPATAN & BEBAN NON OPERASIONAL (NET)' => '=ROUND(B'.$this->requiredRowNumber($rowNumbersByLabel, 'TOTAL PENDAPATAN NON OPERASIONAL')
                        .'-B'.$this->requiredRowNumber($rowNumbersByLabel, 'TOTAL BEBAN NON OPERASIONAL').',2)',
                    'LABA / RUGI BERSIH SEBELUM PAJAK (EBT)' => '=ROUND(B'.$this->requiredRowNumber($rowNumbersByLabel, 'LABA / RUGI OPERASIONAL (INCOME FROM OPERATION)')
                        .'+B'.$this->requiredRowNumber($rowNumbersByLabel, 'TOTAL PENDAPATAN & BEBAN NON OPERASIONAL (NET)').',2)',
                    default => null,
                };
                if ($formula !== null) {
                    $sheet->setCellValue($amountCell, $formula);
                }
                if ($row['label'] === 'LABA / RUGI BERSIH SEBELUM PAJAK (EBT)') {
                    $afterEarningsBeforeTax = true;
                }
            } elseif ($row['type'] === 'final') {
                $ebtRow = $this->requiredRowNumber($rowNumbersByLabel, 'LABA / RUGI BERSIH SEBELUM PAJAK (EBT)');
                $taxFormula = $taxRows === []
                    ? '0'
                    : 'SUM('.implode(',', array_map(fn (int $taxRow) => 'B'.$taxRow, $taxRows)).')';
                $sheet->setCellValue($amountCell, '=ROUND(B'.$ebtRow.'-'.$taxFormula.',2)');
            }
        }
    }

    private function requiredRowNumber(array $rowNumbersByLabel, string $label): int
    {
        if (! isset($rowNumbersByLabel[$label])) {
            throw new LogicException('Baris '.$label.' tidak ditemukan pada ekspor Laba Rugi.');
        }

        return $rowNumbersByLabel[$label];
    }

    private function setSumFormula(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $cell,
        string $column,
        array $rowNumbers
    ): void {
        $references = array_map(fn (int $row) => $column.$row, $rowNumbers);
        $sheet->setCellValue($cell, $references === [] ? '=0' : '=ROUND(SUM('.implode(',', $references).'),2)');
    }

    private function setRangeSumFormula(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $cell,
        string $column,
        int $startRow,
        int $endRow
    ): void {
        $sheet->setCellValue($cell, $endRow < $startRow ? '=0' : '=ROUND(SUM('.$column.$startRow.':'.$column.$endRow.'),2)');
    }

    private function filename(array $report, string $line = ''): string
    {
        $start = $report['tanggalMulai'];
        $end = $report['tanggalAkhir'];
        $period = substr($start, 0, 7) === substr($end, 0, 7)
            ? str_replace('-', '-', substr($end, 0, 7))
            : $start.'-sampai-'.$end;
        $lineSuffix = $line === '' ? '' : '-'.$line;

        return "laba-rugi{$lineSuffix}-{$period}.xlsx";
    }
}
