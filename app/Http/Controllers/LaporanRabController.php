<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use App\Models\Transaksi;
use App\Support\FinancialReportPeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanRabController extends Controller
{
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request)
    {
        $period = FinancialReportPeriod::resolve($request);
        $tahun = $period['year'];
        $bulan = $period['month'];
        $liniUsaha = $this->validatedBusinessLine($request);
        $monthlyReports = $this->monthlyReports($period, $liniUsaha);
        $periodTotals = $this->periodTotals($monthlyReports);
        $report = $monthlyReports->last()['data'];

        return view('laporan.rab', [
            ...$report,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'liniUsaha' => $liniUsaha,
            'years' => $this->availableYears(),
            'monthName' => self::MONTHS[$bulan],
            'period' => $period,
            'tanggalMulai' => $period['start'],
            'tanggalAkhir' => $period['end'],
            'monthlyReports' => $monthlyReports,
            'periodTotals' => $periodTotals,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $period = FinancialReportPeriod::resolve($request);
        $tahun = $period['year'];
        $bulan = $period['month'];
        $liniUsaha = $this->validatedBusinessLine($request);
        $monthlyReports = $this->monthlyReports($period, $liniUsaha);
        $periodTotals = $this->periodTotals($monthlyReports);
        if (count($period['months']) > 1) {
            return $this->exportPeriodSummary($period, $liniUsaha, $monthlyReports, $periodTotals);
        }
        $monthPeriod = $period['months'][0];
        $report = $this->reportData(
            $tahun,
            $bulan,
            $liniUsaha,
            $monthPeriod['start'],
            $monthPeriod['end']
        );
        $lineLabel = $liniUsaha === 'ALL'
            ? 'Semua Lini Usaha'
            : MasterDeskripsi::BUSINESS_LINES[$liniUsaha];
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan RAB');
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'LAPORAN RENCANA ANGGARAN BIAYA');
        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', 'Periode laporan: '.$period['period'].' | Lini usaha: '.$lineLabel);
        $sheet->mergeCells('A3:A4');
        $sheet->setCellValue('A3', 'COA / Pos Anggaran');

        for ($week = 1; $week <= 4; $week++) {
            $startColumn = 2 + (($week - 1) * 2);
            $startLetter = Coordinate::stringFromColumnIndex($startColumn);
            $endLetter = Coordinate::stringFromColumnIndex($startColumn + 1);
            $sheet->mergeCells("{$startLetter}3:{$endLetter}3");
            $range = $report['weekRanges'][$week - 1];
            $sheet->setCellValue("{$startLetter}3", "Minggu {$week} ({$range[0]}-{$range[1]})");
            $sheet->setCellValue("{$startLetter}4", 'Planning');
            $sheet->setCellValue("{$endLetter}4", 'Riil');
        }
        foreach ([
            'J' => 'Total Anggaran Bulanan',
            'K' => 'Sisa Anggaran',
            'L' => 'Persentase Riil',
        ] as $column => $label) {
            $sheet->mergeCells("{$column}3:{$column}4");
            $sheet->setCellValue("{$column}3", $label);
        }

        $row = 5;
        $categoryHeaderRows = [];
        $totalRows = [];
        $allocationTotalRows = [];
        foreach (['CASH_IN' => 'PENERIMAAN UANG TUNAI (CASH-IN)', 'CASH_OUT' => 'PENGELUARAN UANG TUNAI (CASH-OUT)'] as $category => $label) {
            if ($liniUsaha === 'ARS') {
                $label = $category === 'CASH_IN' ? 'PENDAPATAN RECYCLE' : 'BIAYA RECYCLE';
            }
            $sheet->mergeCells("A{$row}:L{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $categoryHeaderRows[] = $row;
            $row++;

            if ($category === 'CASH_OUT' && $liniUsaha !== 'ALL') {
                foreach (MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel) {
                    $sectionItems = array_values(array_filter(
                        $report['items'][$category],
                        fn ($item) => $item['allocation_section'] === $sectionCode
                    ));
                    if ($sectionItems === []) {
                        continue;
                    }

                    $sheet->mergeCells("A{$row}:L{$row}");
                    $sheet->setCellValue("A{$row}", strtoupper($sectionLabel));
                    $categoryHeaderRows[] = $row;
                    $row++;
                    $firstSectionItemRow = $row;

                    foreach ($sectionItems as $item) {
                        $sheet->setCellValue("A{$row}", trim($item['kode_akun'].' - '.$item['nama_deskripsi']));
                        for ($week = 0; $week < 4; $week++) {
                            $planColumn = Coordinate::stringFromColumnIndex(2 + ($week * 2));
                            $actualColumn = Coordinate::stringFromColumnIndex(3 + ($week * 2));
                            $sheet->setCellValue("{$planColumn}{$row}", $item['plan'][$week]);
                            $sheet->setCellValue("{$actualColumn}{$row}", $item['actual'][$week]);
                        }
                        $sheet->setCellValue("J{$row}", '=ROUND(SUM(B'.$row.',D'.$row.',F'.$row.',H'.$row.'),2)');
                        $sheet->setCellValue("K{$row}", '=ROUND(J'.$row.'-SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.'),2)');
                        $sheet->setCellValue("L{$row}", '=ROUND(IFERROR(SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.')/J'.$row.'*100,0),2)');
                        $row++;
                    }

                    $sectionTotalRow = $row;
                    $allocationTotalRows[$sectionCode] = $sectionTotalRow;
                    $sheet->setCellValue("A{$sectionTotalRow}", 'TOTAL '.$sectionLabel);
                    $actualColumns = [];
                    for ($week = 0; $week < 4; $week++) {
                        $planColumn = Coordinate::stringFromColumnIndex(2 + ($week * 2));
                        $actualColumn = Coordinate::stringFromColumnIndex(3 + ($week * 2));
                        $sheet->setCellValue(
                            "{$planColumn}{$sectionTotalRow}",
                            "=ROUND(SUM({$planColumn}{$firstSectionItemRow}:{$planColumn}".($sectionTotalRow - 1).'),2)'
                        );
                        $sheet->setCellValue(
                            "{$actualColumn}{$sectionTotalRow}",
                            "=ROUND(SUM({$actualColumn}{$firstSectionItemRow}:{$actualColumn}".($sectionTotalRow - 1).'),2)'
                        );
                        $actualColumns[] = "{$actualColumn}{$sectionTotalRow}";
                    }
                    $sheet->setCellValue("J{$sectionTotalRow}", '=ROUND(SUM(B'.$sectionTotalRow.',D'.$sectionTotalRow.',F'.$sectionTotalRow.',H'.$sectionTotalRow.'),2)');
                    $sheet->setCellValue("K{$sectionTotalRow}", '=ROUND(J'.$sectionTotalRow.'-SUM('.implode(',', $actualColumns).'),2)');
                    $sheet->setCellValue("L{$sectionTotalRow}", '=ROUND(IFERROR(SUM('.implode(',', $actualColumns).')/J'.$sectionTotalRow.'*100,0),2)');
                    $row++;
                }

                $totalRows[$category] = $row;
                $totalLabel = 'TOTAL PENGELUARAN UANG TUNAI';
                $sheet->setCellValue("A{$row}", $totalLabel);
                for ($week = 0; $week < 4; $week++) {
                    foreach ([0, 1] as $typeOffset) {
                        $column = Coordinate::stringFromColumnIndex(2 + ($week * 2) + $typeOffset);
                        $sectionCells = array_map(fn ($sectionRow) => "{$column}{$sectionRow}", $allocationTotalRows);
                        $sheet->setCellValue("{$column}{$row}", $sectionCells === [] ? '=0' : '=ROUND(SUM('.implode(',', $sectionCells).'),2)');
                    }
                }
                $sectionRows = array_values($allocationTotalRows);
                $sheet->setCellValue("J{$row}", $sectionRows === [] ? '=0' : '=ROUND(SUM('.implode(',', array_map(fn ($sectionRow) => 'J'.$sectionRow, $sectionRows)).'),2)');
                $sheet->setCellValue("K{$row}", '=ROUND(J'.$row.'-SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.'),2)');
                $sheet->setCellValue("L{$row}", '=ROUND(IFERROR(SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.')/J'.$row.'*100,0),2)');
                $row++;

                continue;
            }

            $firstItemRow = $row;
            foreach ($report['items'][$category] as $item) {
                $linePrefix = $liniUsaha === 'ALL' ? '['.$item['lini_usaha_label'].'] ' : '';
                $sheet->setCellValue("A{$row}", $linePrefix.trim($item['kode_akun'].' - '.$item['nama_deskripsi']));
                for ($week = 0; $week < 4; $week++) {
                    $planColumn = Coordinate::stringFromColumnIndex(2 + ($week * 2));
                    $actualColumn = Coordinate::stringFromColumnIndex(3 + ($week * 2));
                    $sheet->setCellValue("{$planColumn}{$row}", $item['plan'][$week]);
                    $sheet->setCellValue("{$actualColumn}{$row}", $item['actual'][$week]);
                }
                $sheet->setCellValue("J{$row}", '=ROUND(SUM(B'.$row.',D'.$row.',F'.$row.',H'.$row.'),2)');
                $sheet->setCellValue("K{$row}", '=ROUND(J'.$row.'-SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.'),2)');
                $sheet->setCellValue("L{$row}", '=ROUND(IFERROR(SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.')/J'.$row.'*100,0),2)');
                $row++;
            }

            $totalRows[$category] = $row;
            $totalLabel = $category === 'CASH_IN' ? 'TOTAL PENERIMAAN UANG TUNAI' : 'TOTAL PENGELUARAN UANG TUNAI';
            if ($liniUsaha === 'ARS') {
                $totalLabel = $category === 'CASH_IN' ? 'TOTAL PENDAPATAN RECYCLE' : 'TOTAL BIAYA RECYCLE';
            }
            $sheet->setCellValue("A{$row}", $totalLabel);
            for ($week = 0; $week < 4; $week++) {
                foreach ([0, 1] as $typeOffset) {
                    $column = Coordinate::stringFromColumnIndex(2 + ($week * 2) + $typeOffset);
                    $formula = $firstItemRow < $row ? "=SUM({$column}{$firstItemRow}:{$column}".($row - 1).')' : '=0';
                    $sheet->setCellValue("{$column}{$row}", $formula);
                }
            }
            $lastItemRow = $row - 1;
            $sheet->setCellValue("J{$row}", $firstItemRow <= $lastItemRow ? '=ROUND(SUM(J'.$firstItemRow.':J'.$lastItemRow.'),2)' : '=0');
            $sheet->setCellValue("K{$row}", '=ROUND(J'.$row.'-SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.'),2)');
            $sheet->setCellValue("L{$row}", '=ROUND(IFERROR(SUM(C'.$row.',E'.$row.',G'.$row.',I'.$row.')/J'.$row.'*100,0),2)');
            $row++;
        }

        $saldoRow = $row;
        $sheet->setCellValue("A{$saldoRow}", 'SALDO AKHIR (KUMULATIF)');
        for ($week = 0; $week < 4; $week++) {
            foreach ([0, 1] as $typeOffset) {
                $column = Coordinate::stringFromColumnIndex(2 + ($week * 2) + $typeOffset);
                $previousBalance = '';
                if ($week > 0) {
                    $previousColumn = Coordinate::stringFromColumnIndex(2 + (($week - 1) * 2) + $typeOffset);
                    $previousBalance = "{$previousColumn}{$saldoRow}+";
                }
                $sheet->setCellValue(
                    "{$column}{$saldoRow}",
                    "=ROUND({$previousBalance}{$column}{$totalRows['CASH_IN']}-{$column}{$totalRows['CASH_OUT']},2)"
                );
            }
        }

        $noteRow = $saldoRow + 1;
        $sheet->mergeCells("A{$noteRow}:L{$noteRow}");
        $sheet->setCellValue("A{$noteRow}", 'Saldo akhir dihitung kumulatif dari penerimaan dikurangi pengeluaran. Batas minggu: 1-9, 10-16, 17-23, dan 24 sampai akhir bulan.');
        $row = $noteRow + 2;
        $allocationSummaryStartRow = null;
        $allocationSummaryEndRow = null;
        if ($liniUsaha !== 'ALL') {
            $allocationSummaryStartRow = $row;
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'RINGKASAN PROPORSI BIAYA');
            $row++;
            foreach ([
                'A' => 'Jenis Biaya',
                'B' => 'RAB',
                'C' => '% RAB',
                'D' => 'Riil',
                'E' => '% Riil',
            ] as $column => $heading) {
                $sheet->setCellValue("{$column}{$row}", $heading);
            }
            $row++;
            foreach (MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel) {
                $sectionRow = $allocationTotalRows[$sectionCode] ?? null;
                $sheet->setCellValue("A{$row}", $sectionLabel);
                if ($sectionRow) {
                    $sheet->setCellValue("B{$row}", "=J{$sectionRow}");
                    $sheet->setCellValue("C{$row}", "=IFERROR(B{$row}/J{$totalRows['CASH_OUT']},0)");
                    $actualCells = [];
                    foreach ([3, 5, 7, 9] as $columnIndex) {
                        $column = Coordinate::stringFromColumnIndex($columnIndex);
                        $actualCells[] = "{$column}{$sectionRow}";
                    }
                    $sheet->setCellValue("D{$row}", '=SUM('.implode(',', $actualCells).')');
                    $actualTotalCells = array_map(
                        fn ($columnIndex) => Coordinate::stringFromColumnIndex($columnIndex).$totalRows['CASH_OUT'],
                        [3, 5, 7, 9]
                    );
                    $sheet->setCellValue("E{$row}", "=IFERROR(D{$row}/SUM(".implode(',', $actualTotalCells)."),0)");
                } else {
                    $sheet->setCellValue("B{$row}", '=0');
                    $sheet->setCellValue("C{$row}", '=0');
                    $sheet->setCellValue("D{$row}", '=0');
                    $sheet->setCellValue("E{$row}", '=0');
                }
                $row++;
            }
            $sheet->setCellValue("A{$row}", 'TOTAL BIAYA');
            $sheet->setCellValue("B{$row}", "=J{$totalRows['CASH_OUT']}");
            $sheet->setCellValue("C{$row}", '=IFERROR(B'.$row.'/J'.$totalRows['CASH_OUT'].',0)');
            $actualTotalCells = array_map(
                fn ($columnIndex) => Coordinate::stringFromColumnIndex($columnIndex).$totalRows['CASH_OUT'],
                [3, 5, 7, 9]
            );
            $sheet->setCellValue("D{$row}", '=SUM('.implode(',', $actualTotalCells).')');
            $sheet->setCellValue("E{$row}", '=IFERROR(D'.$row.'/D'.$row.',0)');
            $allocationSummaryEndRow = $row;
            $sheet->getStyle("C".($noteRow + 3).":C{$row}")->getNumberFormat()->setFormatCode('0.00%');
            $sheet->getStyle("E".($noteRow + 3).":E{$row}")->getNumberFormat()->setFormatCode('0.00%');
            $row += 2;
        }

        $cashBankTitleRow = $row;
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", 'REKONSILIASI SALDO KAS & BANK (SELURUH LINI USAHA)');
        $row++;
        foreach ([
            'A' => 'Sumber Dana',
            'B' => 'Saldo Awal',
            'C' => 'Pemasukan',
            'D' => 'Pengeluaran',
            'E' => 'Saldo Akhir',
        ] as $column => $heading) {
            $sheet->setCellValue("{$column}{$row}", $heading);
        }
        $row++;
        $cashBankStartRow = $row;
        foreach ($report['cashBankReconciliation'] as $accountType => $balances) {
            $sheet->setCellValue("A{$row}", $accountType);
            $sheet->setCellValue("B{$row}", $balances['opening']);
            $sheet->setCellValue("C{$row}", $balances['income']);
            $sheet->setCellValue("D{$row}", $balances['expense']);
            $sheet->setCellValue("E{$row}", '=ROUND(B'.$row.'+C'.$row.'-D'.$row.',2)');
            $row++;
        }
        $sheet->setCellValue("A{$row}", 'TOTAL KAS & BANK');
        foreach (['B' => 'opening', 'C' => 'income', 'D' => 'expense', 'E' => 'ending'] as $column => $key) {
            $sheet->setCellValue("{$column}{$row}", $row > $cashBankStartRow
                ? '=SUM('.$column.$cashBankStartRow.':'.$column.($row - 1).')'
                : '=0');
        }
        $cashBankTotalRow = $row;
        $sheet->getStyle('A1:L4')->getFont()->setBold(true);
        $sheet->getStyle('A1:L1')->getFont()->setSize(15);
        $sheet->getStyle('A3:L4')->getFont()->getColor()->setRGB('111827');
        $sheet->getStyle('A3:L4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A3:L4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBAA19');
        foreach (['B', 'D', 'F', 'H'] as $column) {
            $sheet->getStyle("{$column}5:{$column}{$saldoRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3E8FF');
        }
        foreach (['C', 'E', 'G', 'I'] as $column) {
            $sheet->getStyle("{$column}5:{$column}{$saldoRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D8B4FE');
        }
        foreach ($categoryHeaderRows as $headerRow) {
            $sheet->getStyle("A{$headerRow}:L{$headerRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:L{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
        }
        foreach ([$totalRows['CASH_IN'], $totalRows['CASH_OUT']] as $totalRow) {
            $sheet->getStyle("A{$totalRow}:L{$totalRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$totalRow}:L{$totalRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("A{$totalRow}:L{$totalRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CBD5E1');
        }
        foreach ($allocationTotalRows as $allocationTotalRow) {
            $sheet->getStyle("A{$allocationTotalRow}:L{$allocationTotalRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$allocationTotalRow}:L{$allocationTotalRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CBD5E1');
        }
        if ($allocationSummaryStartRow !== null && $allocationSummaryEndRow !== null) {
            $sheet->getStyle("A{$allocationSummaryStartRow}:E{$allocationSummaryEndRow}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("A".($allocationSummaryStartRow + 1).":E".($allocationSummaryStartRow + 1))
                ->getFont()->setBold(true);
            $sheet->getStyle("A".($allocationSummaryStartRow + 1).":E".($allocationSummaryStartRow + 1))
                ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EAF3F8');
            $sheet->getStyle("B".($allocationSummaryStartRow + 2).":B{$allocationSummaryEndRow}")
                ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
            $sheet->getStyle("D".($allocationSummaryStartRow + 2).":D{$allocationSummaryEndRow}")
                ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
            $sheet->getStyle("A{$allocationSummaryEndRow}:E{$allocationSummaryEndRow}")
                ->getFont()->setBold(true);
            $sheet->getStyle("A{$allocationSummaryEndRow}:E{$allocationSummaryEndRow}")
                ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CBD5E1');
        }
        $cashBankHeaderRow = $cashBankTitleRow + 1;
        $sheet->getStyle("A{$cashBankTitleRow}:E{$cashBankTotalRow}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$cashBankTitleRow}:E{$cashBankTitleRow}")
            ->getFont()->setBold(true);
        $sheet->getStyle("A{$cashBankHeaderRow}:E{$cashBankHeaderRow}")
            ->getFont()->setBold(true);
        $sheet->getStyle("A{$cashBankHeaderRow}:E{$cashBankHeaderRow}")
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EAF3F8');
        $sheet->getStyle("B".($cashBankHeaderRow + 1).":E{$cashBankTotalRow}")
            ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $sheet->getStyle("A{$cashBankTotalRow}:E{$cashBankTotalRow}")
            ->getFont()->setBold(true);
        $sheet->getStyle("A{$cashBankTotalRow}:E{$cashBankTotalRow}")
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CBD5E1');
        $sheet->getStyle("A{$saldoRow}:L{$saldoRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$saldoRow}:L{$saldoRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$saldoRow}:L{$saldoRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBAA19');
        $sheet->getStyle("B5:I{$saldoRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]"Rp" -#,##0;-');
        $sheet->getStyle("B{$saldoRow}:I{$saldoRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $sheet->getStyle("J5:K{$saldoRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $sheet->getStyle("L5:L{$saldoRow}")->getNumberFormat()->setFormatCode('0.00"%"');
        $sheet->getStyle("B5:I{$saldoRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("J5:L{$saldoRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A3:L{$saldoRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(48);
        foreach (range('B', 'I') as $column) {
            $sheet->getColumnDimension($column)->setWidth(18);
        }
        foreach (['J', 'K', 'L'] as $column) {
            $sheet->getColumnDimension($column)->setWidth(20);
        }
        $sheet->freezePane('B5');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $spreadsheet->getProperties()->setTitle('Laporan RAB - '.self::MONTHS[$bulan].' '.$tahun);

        $lineSuffix = $liniUsaha === 'ALL' ? '' : '-'.strtolower($liniUsaha);
        $periodSuffix = $period['full_month_range']
            ? $tahun.'-'.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT)
            : $period['start'].'-sampai-'.$period['end'];
        $filename = 'laporan-rab-'.$periodSuffix.$lineSuffix.'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function detail(Request $request)
    {
        [$tahun, $bulan] = $this->validatedPeriod($request);
        $filters = $request->validate([
            'id_deskripsi' => ['nullable', 'integer', 'exists:master_deskripsi,id_deskripsi'],
            'kategori' => ['nullable', 'in:CASH_IN,CASH_OUT'],
            'minggu' => ['nullable', 'integer', 'between:1,4'],
            'lini' => ['nullable', 'in:ALL,'.implode(',', array_keys(MasterDeskripsi::BUSINESS_LINES))],
            'tanggal_mulai' => ['nullable', 'required_with:tanggal_akhir', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'required_with:tanggal_mulai', 'date_format:Y-m-d'],
        ]);
        $liniUsaha = $filters['lini'] ?? 'ALL';
        $budgetItem = isset($filters['id_deskripsi'])
            ? MasterDeskripsi::with('coa')->findOrFail($filters['id_deskripsi'])
            : null;
        $uniqueCoaMappings = MasterDeskripsi::uniqueCoaMappings();
        $matchingDescriptions = MasterDeskripsi::query()
            ->when($budgetItem, fn ($query) => $query->where('id_deskripsi', $budgetItem->id_deskripsi))
            ->when(
                ! $budgetItem && isset($filters['kategori']),
                fn ($query) => $query->where('kategori', $filters['kategori'])
            )
            ->when(
                $liniUsaha !== 'ALL',
                fn ($query) => $query->where('lini_usaha', $liniUsaha)
            )
            ->get(['id_deskripsi', 'id_coa', 'kategori']);
        $autoMappedAccountIds = $matchingDescriptions
            ->filter(fn ($item) => $item->id_coa && isset($uniqueCoaMappings[$item->kategori.':'.$item->id_coa]))
            ->pluck('id_coa')
            ->unique()
            ->values()
            ->all();
        $monthStart = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $startDate = isset($filters['tanggal_mulai'])
            ? Carbon::parse($filters['tanggal_mulai'])->startOfDay()
            : $monthStart->copy()->startOfDay();
        $endDate = isset($filters['tanggal_akhir'])
            ? Carbon::parse($filters['tanggal_akhir'])->endOfDay()
            : $monthEnd->copy()->endOfDay();
        if (
            $startDate->greaterThan($endDate)
            || $startDate->format('Y-m') !== $monthStart->format('Y-m')
            || $endDate->format('Y-m') !== $monthStart->format('Y-m')
        ) {
            abort(422, 'Rentang rincian transaksi harus berada dalam bulan yang dipilih.');
        }
        $weekRanges = $this->weekRanges((int) $monthEnd->day);

        $query = Transaksi::query()
            ->with(['budgetItem', 'sourceAccount', 'details'])
            ->where('tgl_transaksi', '>=', $startDate->toDateString())
            ->where('tgl_transaksi', '<', $endDate->copy()->addDay()->toDateString())
            ->when($budgetItem, function ($query, $item) use ($autoMappedAccountIds) {
                $query->where(function ($query) use ($item, $autoMappedAccountIds) {
                    $query->where('id_deskripsi', $item->id_deskripsi);
                    if ($autoMappedAccountIds !== []) {
                        $query->orWhere(function ($query) use ($autoMappedAccountIds) {
                            $query->whereNull('id_deskripsi')
                                ->whereHas('details', fn ($details) => $details->whereIn('id_coa', $autoMappedAccountIds));
                        });
                    }
                });
            })
            ->when(
                $budgetItem && isset($filters['kategori']) && $budgetItem->kategori !== $filters['kategori'],
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->when(
                ! $budgetItem && isset($filters['kategori']),
                function ($query) use ($filters, $autoMappedAccountIds) {
                    $query->where(function ($query) use ($filters, $autoMappedAccountIds) {
                        $query->whereHas('budgetItem', fn ($items) => $items->where('kategori', $filters['kategori']));
                        if ($autoMappedAccountIds !== []) {
                            $query->orWhere(function ($query) use ($autoMappedAccountIds) {
                                $query->whereNull('id_deskripsi')
                                    ->whereHas('details', fn ($details) => $details->whereIn('id_coa', $autoMappedAccountIds));
                            });
                        }
                    });
                }
            )
            ->when(
                ! $budgetItem && ! isset($filters['kategori']),
                function ($query) use ($autoMappedAccountIds) {
                    $query->where(function ($query) use ($autoMappedAccountIds) {
                        $query->whereNotNull('id_deskripsi');
                        if ($autoMappedAccountIds !== []) {
                            $query->orWhere(function ($query) use ($autoMappedAccountIds) {
                                $query->whereNull('id_deskripsi')
                                    ->whereHas('details', fn ($details) => $details->whereIn('id_coa', $autoMappedAccountIds));
                            });
                        }
                    });
                }
            )
            ->when(
                $liniUsaha !== 'ALL',
                function ($query) use ($liniUsaha, $autoMappedAccountIds) {
                    $query->where(function ($query) use ($liniUsaha, $autoMappedAccountIds) {
                        $query->whereHas('budgetItem', fn ($items) => $items->where('lini_usaha', $liniUsaha));
                        if ($autoMappedAccountIds !== []) {
                            $query->orWhere(function ($query) use ($autoMappedAccountIds) {
                                $query->whereNull('id_deskripsi')
                                    ->whereHas('details', fn ($details) => $details->whereIn('id_coa', $autoMappedAccountIds));
                            });
                        }
                    });
                }
            )
            ->when($filters['minggu'] ?? null, function ($query, $week) use ($startDate, $endDate, $monthStart, $weekRanges) {
                $range = $weekRanges[$week - 1];
                $weekStart = $monthStart->copy()->setDay($range[0])->max($startDate);
                $weekEndExclusive = $monthStart->copy()->setDay($range[1])->addDay()->min($endDate->copy()->addDay());
                $query->where('tgl_transaksi', '>=', $weekStart->toDateString())
                    ->where('tgl_transaksi', '<', $weekEndExclusive->toDateString());
            })
            ->orderBy('tgl_transaksi')
            ->orderBy('id_transaksi');

        $transactions = $query->get()->map(function (Transaksi $transaction) use ($uniqueCoaMappings) {
            $sourceDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa
            );
            $budgetItem = $transaction->budgetItem;
            if (! $budgetItem && $sourceDetail) {
                $counterpartDetail = $transaction->details->first(
                    fn ($detail) => (int) $detail->id_coa !== (int) $transaction->id_sumber_coa
                );
                $category = (float) $sourceDetail->debit > 0 ? 'CASH_IN' : 'CASH_OUT';
                $budgetItem = $counterpartDetail
                    ? ($uniqueCoaMappings[$category.':'.$counterpartDetail->id_coa] ?? null)
                    : null;
            }
            $isIncome = $budgetItem?->kategori === 'CASH_IN';

            return [
                'transaction' => $transaction,
                'amount' => (float) ($isIncome ? $sourceDetail?->debit : $sourceDetail?->kredit),
                'budget_item' => $budgetItem,
            ];
        });

        return view('laporan.rab-detail', [
            'transactions' => $transactions,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'liniUsaha' => $liniUsaha,
            'businessLines' => MasterDeskripsi::BUSINESS_LINES,
            'monthName' => self::MONTHS[$bulan],
            'filters' => $filters,
            'weekName' => isset($filters['minggu'])
                ? 'Minggu '.$filters['minggu'].' ('.$weekRanges[$filters['minggu'] - 1][0].'-'.$weekRanges[$filters['minggu'] - 1][1].')'
                : null,
            'weekRanges' => $weekRanges,
            'budgetItem' => $budgetItem,
        ]);
    }

    private function monthlyReports(array $period, string $liniUsaha): \Illuminate\Support\Collection
    {
        return collect($period['months'])->map(function (array $monthPeriod) use ($liniUsaha) {
            return [
                ...$monthPeriod,
                'data' => $this->reportData(
                    $monthPeriod['year'],
                    $monthPeriod['month'],
                    $liniUsaha,
                    $monthPeriod['start'],
                    $monthPeriod['end']
                ),
            ];
        });
    }

    private function periodTotals(\Illuminate\Support\Collection $monthlyReports): array
    {
        $keys = [
            'income_budget',
            'income_actual',
            'expense_budget',
            'expense_actual',
            'budget_balance',
            'actual_balance',
        ];
        $totals = [];
        foreach ($keys as $key) {
            $totals[$key] = round($monthlyReports->sum(fn ($month) => $month['data']['lineSummary'][$key]), 2);
        }

        return $totals;
    }

    private function formatPeriodRange(string $start, string $end): string
    {
        $formattedStart = FinancialReportPeriod::formatDate($start);
        $formattedEnd = FinancialReportPeriod::formatDate($end);

        return $formattedStart === $formattedEnd
            ? $formattedStart
            : $formattedStart.' – '.$formattedEnd;
    }

    private function exportPeriodSummary(
        array $period,
        string $liniUsaha,
        \Illuminate\Support\Collection $monthlyReports,
        array $periodTotals
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet;
        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan Periode');
        $lineLabel = $liniUsaha === 'ALL'
            ? 'Semua Lini Usaha'
            : MasterDeskripsi::BUSINESS_LINES[$liniUsaha];
        $summary->mergeCells('A1:H1');
        $summary->setCellValue('A1', 'LAPORAN RAB AKUMULATIF');
        $summary->mergeCells('A2:H2');
        $summary->setCellValue('A2', 'Periode: '.$period['period'].' | Lini usaha: '.$lineLabel);
        $summary->fromArray([
            ['Bulan', 'Tanggal Realisasi', 'RAB Penerimaan', 'Realisasi Penerimaan', 'RAB Pengeluaran', 'Realisasi Pengeluaran', 'Saldo Anggaran', 'Saldo Realisasi'],
        ], null, 'A4');
        $row = 5;
        $summaryRows = [];
        $monthSheetInfo = [];
        foreach ($monthlyReports as $monthReport) {
            $monthSummary = $monthReport['data']['lineSummary'];
            $sheetName = substr($monthReport['label'], 0, 31);
            $itemCount = count($monthReport['data']['items']['CASH_IN']) + count($monthReport['data']['items']['CASH_OUT']);
            $summary->fromArray([[
                $monthReport['label'],
                $this->formatPeriodRange($monthReport['start'], $monthReport['end']),
                $monthSummary['income_budget'],
                $monthSummary['income_actual'],
                $monthSummary['expense_budget'],
                $monthSummary['expense_actual'],
                $monthSummary['budget_balance'],
                $monthSummary['actual_balance'],
            ]], null, 'A'.$row);
            $summaryRows[] = $row;
            $monthSheetInfo[$monthReport['label']] = [
                'name' => $sheetName,
                'first' => 5,
                'last' => 4 + $itemCount,
            ];
            $row++;
        }
        $lastMonthRow = $row - 1;
        $summary->fromArray([[
            'TOTAL AKUMULASI PERIODE',
            '',
            $periodTotals['income_budget'],
            $periodTotals['income_actual'],
            $periodTotals['expense_budget'],
            $periodTotals['expense_actual'],
            $periodTotals['budget_balance'],
            $periodTotals['actual_balance'],
        ]], null, 'A'.$row);
        foreach ($monthlyReports as $monthReport) {
            $summaryRow = array_shift($summaryRows);
            $monthInfo = $monthSheetInfo[$monthReport['label']];
            $sheetReference = "'".str_replace("'", "''", $monthInfo['name'])."'!";
            if ($monthInfo['last'] >= $monthInfo['first']) {
                foreach ([
                    'C' => ['Penerimaan', 'D'],
                    'D' => ['Penerimaan', 'E'],
                    'E' => ['Pengeluaran', 'D'],
                    'F' => ['Pengeluaran', 'E'],
                ] as $column => [$category, $valueColumn]) {
                    $summary->setCellValue(
                        $column.$summaryRow,
                        '=ROUND(SUMIF('.$sheetReference.'$B$'.$monthInfo['first'].':$B$'.$monthInfo['last'].',"'.$category.'",'
                            .$sheetReference.'$'.$valueColumn.'$'.$monthInfo['first'].':$'.$valueColumn.'$'.$monthInfo['last'].'),2)'
                    );
                }
            } else {
                foreach (['C', 'D', 'E', 'F'] as $column) {
                    $summary->setCellValue($column.$summaryRow, '=0');
                }
            }
            $summary->setCellValue('G'.$summaryRow, '=ROUND(C'.$summaryRow.'-E'.$summaryRow.',2)');
            $summary->setCellValue('H'.$summaryRow, '=ROUND(D'.$summaryRow.'-F'.$summaryRow.',2)');
        }
        foreach (['C', 'D', 'E', 'F'] as $column) {
            $summary->setCellValue(
                $column.$row,
                $lastMonthRow >= 5 ? '=ROUND(SUM('.$column.'5:'.$column.$lastMonthRow.'),2)' : '=0'
            );
        }
        $summary->setCellValue('G'.$row, '=ROUND(C'.$row.'-E'.$row.',2)');
        $summary->setCellValue('H'.$row, '=ROUND(D'.$row.'-F'.$row.',2)');
        $summary->getStyle('A1:H1')->getFont()->setBold(true)->setSize(16);
        $summary->getStyle('A4:H4')->getFont()->setBold(true);
        $summary->getStyle('A4:H4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBAA19');
        foreach (['C', 'E'] as $column) {
            $summary->getStyle("{$column}5:{$column}{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3E8FF');
        }
        foreach (['D', 'F'] as $column) {
            $summary->getStyle("{$column}5:{$column}{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D8B4FE');
        }
        $summary->getStyle('A4:H'.$row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $summary->getStyle('C5:H'.$row)->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $summary->getStyle('A'.$row.':H'.$row)->getFont()->setBold(true);
        foreach (range('A', 'H') as $column) {
            $summary->getColumnDimension($column)->setAutoSize(true);
        }

        foreach ($monthlyReports as $monthReport) {
            $monthSheet = $spreadsheet->createSheet();
            $monthSheet->setTitle(substr($monthReport['label'], 0, 31));
            $monthSheet->mergeCells('A1:G1');
            $monthSheet->setCellValue('A1', 'RINCIAN RAB - '.$monthReport['label']);
            $monthSheet->mergeCells('A2:G2');
            $monthSheet->setCellValue('A2', 'Periode: '.$this->formatPeriodRange($monthReport['start'], $monthReport['end']));
            $monthSheet->fromArray([[
                'COA / Pos Anggaran',
                'Kategori',
                'Lini Usaha',
                'RAB Bulanan',
                'Realisasi',
                'Sisa Anggaran',
                'Persentase Riil',
            ]], null, 'A4');
            $detailRow = 5;
            foreach (['CASH_IN', 'CASH_OUT'] as $category) {
                foreach ($monthReport['data']['items'][$category] as $item) {
                    $monthSheet->fromArray([[
                        trim($item['kode_akun'].' - '.$item['nama_deskripsi']),
                        $category === 'CASH_IN' ? 'Penerimaan' : 'Pengeluaran',
                        $item['lini_usaha_label'],
                        $item['budget_total'],
                        $item['realization_total'],
                        null,
                        null,
                    ]], null, 'A'.$detailRow);
                    $monthSheet->setCellValue('F'.$detailRow, '=ROUND(D'.$detailRow.'-E'.$detailRow.',2)');
                    $monthSheet->setCellValue('G'.$detailRow, '=ROUND(IFERROR(E'.$detailRow.'/D'.$detailRow.'*100,0),2)');
                    $detailRow++;
                }
            }
            $lastDetailRow = $detailRow - 1;
            $monthSheet->setCellValue("A{$detailRow}", 'TOTAL');
            $monthSheet->setCellValue('D'.$detailRow, $lastDetailRow >= 5 ? '=ROUND(SUM(D5:D'.$lastDetailRow.'),2)' : '=0');
            $monthSheet->setCellValue('E'.$detailRow, $lastDetailRow >= 5 ? '=ROUND(SUM(E5:E'.$lastDetailRow.'),2)' : '=0');
            $monthSheet->setCellValue('F'.$detailRow, '=ROUND(D'.$detailRow.'-E'.$detailRow.',2)');
            $monthSheet->setCellValue('G'.$detailRow, '=ROUND(IFERROR(E'.$detailRow.'/D'.$detailRow.'*100,0),2)');
            $monthSheet->getStyle('A1:G1')->getFont()->setBold(true)->setSize(14);
            $monthSheet->getStyle('A4:G4')->getFont()->setBold(true);
            $monthSheet->getStyle('A4:G4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBAA19');
            $monthSheet->getStyle("A4:G{$detailRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $monthSheet->getStyle("D5:D{$detailRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3E8FF');
            $monthSheet->getStyle("E5:E{$detailRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D8B4FE');
            $monthSheet->getStyle("D5:F{$detailRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
            $monthSheet->getStyle("G5:G{$detailRow}")->getNumberFormat()->setFormatCode('0.00"%"');
            $monthSheet->getStyle("A{$detailRow}:G{$detailRow}")->getFont()->setBold(true);
            foreach (range('A', 'G') as $column) {
                $monthSheet->getColumnDimension($column)->setAutoSize(true);
            }
            $monthSheet->freezePane('A5');
        }

        $start = $period['start'];
        $end = $period['end'];
        $lineSuffix = $liniUsaha === 'ALL' ? '' : '-'.strtolower($liniUsaha);
        $filename = "laporan-rab-{$start}-sampai-{$end}{$lineSuffix}.xlsx";
        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function validatedPeriod(Request $request): array
    {
        $period = $request->validate([
            'tahun' => ['sometimes', 'integer', 'between:1900,2100'],
            'bulan' => ['sometimes', 'integer', 'between:1,12'],
        ]);

        return [
            (int) ($period['tahun'] ?? date('Y')),
            (int) ($period['bulan'] ?? date('m')),
        ];
    }

    private function validatedBusinessLine(Request $request): string
    {
        $validated = $request->validate([
            'lini' => ['sometimes', 'in:ALL,'.implode(',', array_keys(MasterDeskripsi::BUSINESS_LINES))],
        ]);

        return $validated['lini'] ?? 'ALL';
    }

    private function availableYears(): array
    {
        $budgetYears = Budget::query()->distinct()->pluck('tahun')->map(fn ($year) => (int) $year);
        $transactionYears = Transaksi::query()
            ->select('tgl_transaksi')
            ->distinct()
            ->pluck('tgl_transaksi')
            ->map(fn ($date) => (int) date('Y', strtotime($date)));

        return $budgetYears
            ->merge($transactionYears)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function reportData(
        int $tahun,
        int $bulan,
        string $liniUsaha,
        ?string $rangeStart = null,
        ?string $rangeEnd = null
    ): array
    {
        $budgets = Budget::query()
            ->where('tahun', (string) $tahun)
            ->where('bulan', $bulan)
            ->get()
            ->keyBy('id_deskripsi');
        $items = MasterDeskripsi::query()
            ->with('coa')
            ->when($liniUsaha !== 'ALL', fn ($query) => $query->where('lini_usaha', $liniUsaha))
            ->orderBy('urutan')
            ->orderBy('nama_deskripsi')
            ->get();
        $itemsById = $items->keyBy('id_deskripsi');
        $uniqueCoaMappingsByAccount = MasterDeskripsi::uniqueCoaMappingsByAccount();
        $reportItems = ['CASH_IN' => [], 'CASH_OUT' => []];
        $actualByItem = [];

        $startDate = $rangeStart
            ? Carbon::parse($rangeStart)->startOfDay()
            : now()->setDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $rangeEnd
            ? Carbon::parse($rangeEnd)->endOfDay()
            : $startDate->copy()->endOfMonth()->endOfDay();
        $weekRanges = $this->weekRanges((int) $startDate->daysInMonth);
        $transactions = Transaksi::query()
            ->with('details')
            ->where('tgl_transaksi', '>=', $startDate->toDateString())
            ->where('tgl_transaksi', '<', $endDate->copy()->addDay()->toDateString())
            ->get();

        foreach ($transactions as $transaction) {
            $sourceDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa
            );
            $counterpartDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa !== (int) $transaction->id_sumber_coa
            );
            $item = $itemsById->get($transaction->id_deskripsi);
            if (! $item && $transaction->id_deskripsi === null && $counterpartDetail) {
                $mapping = $uniqueCoaMappingsByAccount[$counterpartDetail->id_coa] ?? null;
                $item = $mapping ? $itemsById->get($mapping->id_deskripsi) : null;
            }
            if (! $item || ! $sourceDetail || ! $counterpartDetail) {
                continue;
            }

            $amount = $item->kategori === 'CASH_IN'
                ? (float) $counterpartDetail->kredit - (float) $counterpartDetail->debit
                : (float) $counterpartDetail->debit - (float) $counterpartDetail->kredit;
            $day = (int) $transaction->tgl_transaksi->day;
            $weekIndex = $day <= 9 ? 0 : ($day <= 16 ? 1 : ($day <= 23 ? 2 : 3));
            $actualByItem[$item->id_deskripsi][$weekIndex] = ($actualByItem[$item->id_deskripsi][$weekIndex] ?? 0) + $amount;
        }

        foreach ($items as $item) {
            $budget = $budgets->get($item->id_deskripsi);
            $plan = [];
            $actual = [];
            for ($week = 1; $week <= 4; $week++) {
                $plan[] = round((float) ($budget?->{"minggu_{$week}"} ?? 0), 2);
                $actual[] = round((float) ($actualByItem[$item->id_deskripsi][$week - 1] ?? 0), 2);
            }
            $budgetTotal = round(array_sum($plan), 2);
            $realizationTotal = round(array_sum($actual), 2);

            $reportItems[$item->kategori][] = [
                'id_deskripsi' => $item->id_deskripsi,
                'kode_akun' => $item->coa?->kode_akun ?? '-',
                'nama_akun' => $item->coa?->nama_akun ?? null,
                'nama_deskripsi' => $item->nama_deskripsi,
                'lini_usaha' => $item->lini_usaha,
                'lini_usaha_label' => MasterDeskripsi::BUSINESS_LINES[$item->lini_usaha] ?? MasterDeskripsi::BUSINESS_LINES[MasterDeskripsi::DEFAULT_BUSINESS_LINE],
                'allocation_section' => MasterDeskripsi::allocationSection(
                    $item->coa?->kode_akun,
                    $item->lini_usaha,
                    $item->allocation_section
                ),
                'plan' => $plan,
                'actual' => $actual,
                'budget_total' => $budgetTotal,
                'realization_total' => $realizationTotal,
                'remaining_budget' => round($budgetTotal - $realizationTotal, 2),
                'realization_percentage' => $budgetTotal === 0.0
                    ? 0.0
                    : round(($realizationTotal / $budgetTotal) * 100, 2),
            ];
        }

        $totals = [];
        foreach (['CASH_IN', 'CASH_OUT'] as $category) {
            $plannedItems = array_column($reportItems[$category], 'plan');
            $actualItems = array_column($reportItems[$category], 'actual');
            $totals[$category] = ['plan' => [], 'actual' => []];
            for ($week = 0; $week < 4; $week++) {
                $totals[$category]['plan'][$week] = round(array_sum(array_column($plannedItems, $week)), 2);
                $totals[$category]['actual'][$week] = round(array_sum(array_column($actualItems, $week)), 2);
            }
            $totals[$category]['budget_total'] = round(array_sum($totals[$category]['plan']), 2);
            $totals[$category]['realization_total'] = round(array_sum($totals[$category]['actual']), 2);
            $totals[$category]['remaining_budget'] = round(
                $totals[$category]['budget_total'] - $totals[$category]['realization_total'],
                2
            );
            $totals[$category]['realization_percentage'] = $totals[$category]['budget_total'] === 0.0
                ? 0.0
                : round(($totals[$category]['realization_total'] / $totals[$category]['budget_total']) * 100, 2);
        }

        $endingBalance = ['plan' => [], 'actual' => []];
        $runningPlan = 0.0;
        $runningActual = 0.0;
        for ($week = 0; $week < 4; $week++) {
            $runningPlan += $totals['CASH_IN']['plan'][$week] - $totals['CASH_OUT']['plan'][$week];
            $runningActual += $totals['CASH_IN']['actual'][$week] - $totals['CASH_OUT']['actual'][$week];
            $endingBalance['plan'][$week] = round($runningPlan, 2);
            $endingBalance['actual'][$week] = round($runningActual, 2);
        }

        $expenseDenominators = [
            'budget' => $totals['CASH_OUT']['budget_total'],
            'actual' => $totals['CASH_OUT']['realization_total'],
        ];
        $allocationSummary = [];
        foreach (MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel) {
            $sectionItems = array_values(array_filter(
                $reportItems['CASH_OUT'],
                fn ($item) => $item['allocation_section'] === $sectionCode
            ));
            $sectionBudget = round(array_sum(array_column($sectionItems, 'budget_total')), 2);
            $sectionActual = round(array_sum(array_column($sectionItems, 'realization_total')), 2);
            $allocationSummary[$sectionCode] = [
                'label' => $sectionLabel,
                'budget_total' => $sectionBudget,
                'budget_percentage' => $expenseDenominators['budget'] > 0
                    ? round(($sectionBudget / $expenseDenominators['budget']) * 100, 2)
                    : 0.0,
                'realization_total' => $sectionActual,
                'realization_percentage' => $expenseDenominators['actual'] > 0
                    ? round(($sectionActual / $expenseDenominators['actual']) * 100, 2)
                    : 0.0,
            ];
        }

        $cashBankReconciliation = $this->cashBankReconciliation($startDate, $endDate);

        return [
            'items' => $reportItems,
            'totals' => $totals,
            'endingBalance' => $endingBalance,
            'allocationSummary' => $allocationSummary,
            'allocationSections' => MasterDeskripsi::ALLOCATION_SECTIONS,
            'lineSummary' => [
                'income_budget' => $totals['CASH_IN']['budget_total'],
                'income_actual' => $totals['CASH_IN']['realization_total'],
                'expense_budget' => $totals['CASH_OUT']['budget_total'],
                'expense_actual' => $totals['CASH_OUT']['realization_total'],
                'budget_balance' => round($totals['CASH_IN']['budget_total'] - $totals['CASH_OUT']['budget_total'], 2),
                'actual_balance' => round($totals['CASH_IN']['realization_total'] - $totals['CASH_OUT']['realization_total'], 2),
            ],
            'cashBankReconciliation' => $cashBankReconciliation,
            'weekRanges' => $weekRanges,
            'businessLines' => MasterDeskripsi::BUSINESS_LINES,
            'liniUsaha' => $liniUsaha,
        ];
    }

    private function cashBankReconciliation($startDate, $endDate): array
    {
        $accountGroups = [
            'Kas' => ChartOfAccount::query()->cashSources()->get(['id_coa', 'opening_balance']),
            'Bank' => ChartOfAccount::query()->bankSources()->get(['id_coa', 'opening_balance']),
        ];
        $reconciliation = [];

        foreach ($accountGroups as $label => $accounts) {
            $accountIds = $accounts->pluck('id_coa');
            $openingBalances = (float) $accounts->sum('opening_balance');
            $movements = DB::table('detail_transaksi')
                ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
                ->whereIn('detail_transaksi.id_coa', $accountIds)
                ->whereDate('transaksi.tgl_transaksi', '<=', $endDate->toDateString())
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN transaksi.tgl_transaksi < ? THEN detail_transaksi.debit - detail_transaksi.kredit ELSE 0 END), 0) as prior_movement',
                    [$startDate->toDateString()]
                )
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN transaksi.tgl_transaksi >= ? AND transaksi.tgl_transaksi <= ? THEN detail_transaksi.debit ELSE 0 END), 0) as period_income',
                    [$startDate->toDateString(), $endDate->toDateString()]
                )
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN transaksi.tgl_transaksi >= ? AND transaksi.tgl_transaksi <= ? THEN detail_transaksi.kredit ELSE 0 END), 0) as period_expense',
                    [$startDate->toDateString(), $endDate->toDateString()]
                )
                ->first();

            $opening = round($openingBalances + (float) $movements->prior_movement, 2);
            $income = round((float) $movements->period_income, 2);
            $expense = round((float) $movements->period_expense, 2);
            $reconciliation[$label] = [
                'opening' => $opening,
                'income' => $income,
                'expense' => $expense,
                'ending' => round($opening + $income - $expense, 2),
            ];
        }

        return $reconciliation;
    }

    private function weekRanges(int $daysInMonth): array
    {
        return [
            [1, 9],
            [10, 16],
            [17, 23],
            [24, $daysInMonth],
        ];
    }
}
