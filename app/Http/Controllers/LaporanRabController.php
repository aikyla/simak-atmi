<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\MasterDeskripsi;
use App\Models\Transaksi;
use Illuminate\Http\Request;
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
        [$tahun, $bulan] = $this->validatedPeriod($request);
        $report = $this->reportData($tahun, $bulan);

        return view('laporan.rab', [
            ...$report,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'years' => $this->availableYears(),
            'monthName' => self::MONTHS[$bulan],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$tahun, $bulan] = $this->validatedPeriod($request);
        $report = $this->reportData($tahun, $bulan);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan RAB');
        $sheet->mergeCells('A1:M1');
        $sheet->setCellValue('A1', 'LAPORAN RENCANA ANGGARAN BIAYA');
        $sheet->mergeCells('A2:M2');
        $sheet->setCellValue('A2', 'Periode laporan: '.self::MONTHS[$bulan].' '.$tahun);
        $sheet->mergeCells('A3:A4');
        $sheet->setCellValue('A3', 'COA / Pos Anggaran');

        for ($week = 1; $week <= 4; $week++) {
            $startColumn = 2 + (($week - 1) * 2);
            $startLetter = Coordinate::stringFromColumnIndex($startColumn);
            $endLetter = Coordinate::stringFromColumnIndex($startColumn + 1);
            $sheet->mergeCells("{$startLetter}3:{$endLetter}3");
            $range = $report['weekRanges'][$week - 1];
            $sheet->setCellValue("{$startLetter}3", "Minggu {$week} ({$range[0]}-{$range[1]})");
            $sheet->setCellValue("{$startLetter}4", 'Rencana');
            $sheet->setCellValue("{$endLetter}4", 'Realisasi');
        }
        foreach ([
            'J' => 'Total Pagu',
            'K' => 'Total Realisasi',
            'L' => 'Sisa Anggaran',
            'M' => 'Persentase Realisasi',
        ] as $column => $label) {
            $sheet->mergeCells("{$column}3:{$column}4");
            $sheet->setCellValue("{$column}3", $label);
        }

        $row = 5;
        $categoryHeaderRows = [];
        $totalRows = [];
        foreach (['CASH_IN' => 'PENERIMAAN UANG TUNAI (CASH-IN)', 'CASH_OUT' => 'PENGELUARAN UANG TUNAI (CASH-OUT)'] as $category => $label) {
            $sheet->mergeCells("A{$row}:M{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $categoryHeaderRows[] = $row;
            $row++;
            $firstItemRow = $row;

            foreach ($report['items'][$category] as $item) {
                $sheet->setCellValue("A{$row}", trim($item['kode_akun'].' - '.$item['nama_deskripsi']));
                for ($week = 0; $week < 4; $week++) {
                    $planColumn = Coordinate::stringFromColumnIndex(2 + ($week * 2));
                    $actualColumn = Coordinate::stringFromColumnIndex(3 + ($week * 2));
                    $sheet->setCellValue("{$planColumn}{$row}", $item['plan'][$week]);
                    $sheet->setCellValue("{$actualColumn}{$row}", $item['actual'][$week]);
                }
                $sheet->setCellValue("J{$row}", $item['budget_total']);
                $sheet->setCellValue("K{$row}", $item['realization_total']);
                $sheet->setCellValue("L{$row}", $item['remaining_budget']);
                $sheet->setCellValue("M{$row}", $item['realization_percentage']);
                $row++;
            }

            $totalRows[$category] = $row;
            $sheet->setCellValue("A{$row}", $category === 'CASH_IN' ? 'TOTAL PENERIMAAN UANG TUNAI' : 'TOTAL PENGELUARAN UANG TUNAI');
            for ($week = 0; $week < 4; $week++) {
                foreach ([0, 1] as $typeOffset) {
                    $column = Coordinate::stringFromColumnIndex(2 + ($week * 2) + $typeOffset);
                    $formula = $firstItemRow < $row ? "=SUM({$column}{$firstItemRow}:{$column}".($row - 1).')' : '=0';
                    $sheet->setCellValue("{$column}{$row}", $formula);
                }
            }
            foreach ([
                'J' => 'budget_total',
                'K' => 'realization_total',
                'L' => 'remaining_budget',
                'M' => 'realization_percentage',
            ] as $column => $key) {
                $sheet->setCellValue("{$column}{$row}", $report['totals'][$category][$key]);
            }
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
                    "={$previousBalance}{$column}{$totalRows['CASH_IN']}-{$column}{$totalRows['CASH_OUT']}"
                );
            }
        }

        $noteRow = $saldoRow + 1;
        $sheet->mergeCells("A{$noteRow}:M{$noteRow}");
        $sheet->setCellValue("A{$noteRow}", 'Saldo akhir dihitung kumulatif dari penerimaan dikurangi pengeluaran. Batas minggu: 1-9, 10-16, 17-23, dan 24 sampai akhir bulan.');
        $sheet->getStyle('A1:M4')->getFont()->setBold(true);
        $sheet->getStyle('A1:M1')->getFont()->setSize(15);
        $sheet->getStyle('A3:M4')->getFont()->getColor()->setRGB('111827');
        $sheet->getStyle('A3:M4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A3:M4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBAA19');
        foreach ($categoryHeaderRows as $headerRow) {
            $sheet->getStyle("A{$headerRow}:M{$headerRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:M{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
        }
        foreach ([$totalRows['CASH_IN'], $totalRows['CASH_OUT']] as $totalRow) {
            $sheet->getStyle("A{$totalRow}:M{$totalRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$totalRow}:M{$totalRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("A{$totalRow}:M{$totalRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CBD5E1');
        }
        $sheet->getStyle("A{$saldoRow}:M{$saldoRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$saldoRow}:M{$saldoRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$saldoRow}:M{$saldoRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBAA19');
        $sheet->getStyle("B5:I{$saldoRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]"Rp" -#,##0;-');
        $sheet->getStyle("B{$saldoRow}:I{$saldoRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $sheet->getStyle("J5:L{$saldoRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $sheet->getStyle("M5:M{$saldoRow}")->getNumberFormat()->setFormatCode('0.00"%"');
        $sheet->getStyle("B5:I{$saldoRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("J5:M{$saldoRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A3:M{$saldoRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(48);
        foreach (range('B', 'I') as $column) {
            $sheet->getColumnDimension($column)->setWidth(18);
        }
        foreach (['J', 'K', 'L'] as $column) {
            $sheet->getColumnDimension($column)->setWidth(20);
        }
        $sheet->getColumnDimension('M')->setWidth(22);
        $sheet->freezePane('B5');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $spreadsheet->getProperties()->setTitle('Laporan RAB - '.self::MONTHS[$bulan].' '.$tahun);

        $filename = "laporan-rab-{$tahun}-".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'.xlsx';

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
        ]);
        $startDate = now()->setDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();
        $weekRanges = $this->weekRanges((int) $endDate->day);

        $query = Transaksi::query()
            ->with(['budgetItem', 'sourceAccount', 'details'])
            ->where('tgl_transaksi', '>=', $startDate->toDateString())
            ->where('tgl_transaksi', '<', $endDate->copy()->addDay()->toDateString())
            ->whereNotNull('id_deskripsi')
            ->when($filters['id_deskripsi'] ?? null, fn ($query, $id) => $query->where('id_deskripsi', $id))
            ->when(
                $filters['kategori'] ?? null,
                fn ($query, $category) => $query->whereHas('budgetItem', fn ($items) => $items->where('kategori', $category))
            )
            ->when($filters['minggu'] ?? null, function ($query, $week) use ($startDate, $endDate, $weekRanges) {
                $range = $weekRanges[$week - 1];
                $weekStart = $startDate->copy()->setDay($range[0]);
                $weekEndExclusive = $endDate->copy()->setDay($range[1])->addDay();
                $query->where('tgl_transaksi', '>=', $weekStart->toDateString())
                    ->where('tgl_transaksi', '<', $weekEndExclusive->toDateString());
            })
            ->orderBy('tgl_transaksi')
            ->orderBy('id_transaksi');

        $transactions = $query->get()->map(function (Transaksi $transaction) {
            $sourceDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa
            );
            $isIncome = $transaction->budgetItem?->kategori === 'CASH_IN';

            return [
                'transaction' => $transaction,
                'amount' => (float) ($isIncome ? $sourceDetail?->debit : $sourceDetail?->kredit),
            ];
        });

        return view('laporan.rab-detail', [
            'transactions' => $transactions,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'monthName' => self::MONTHS[$bulan],
            'filters' => $filters,
            'weekName' => isset($filters['minggu'])
                ? 'Minggu '.$filters['minggu'].' ('.$weekRanges[$filters['minggu'] - 1][0].'-'.$weekRanges[$filters['minggu'] - 1][1].')'
                : null,
            'weekRanges' => $weekRanges,
            'budgetItem' => isset($filters['id_deskripsi'])
                ? MasterDeskripsi::with('coa')->findOrFail($filters['id_deskripsi'])
                : null,
        ]);
    }

    private function validatedPeriod(Request $request): array
    {
        $period = $request->validate([
            'tahun' => ['sometimes', 'integer', 'between:1900,2100'],
            'bulan' => ['sometimes', 'integer', 'between:1,12'],
        ]);

        return [
            (int) ($period['tahun'] ?? now()->year),
            (int) ($period['bulan'] ?? now()->month),
        ];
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

    private function reportData(int $tahun, int $bulan): array
    {
        $budgets = Budget::query()
            ->where('tahun', (string) $tahun)
            ->where('bulan', $bulan)
            ->get()
            ->keyBy('id_deskripsi');
        $items = MasterDeskripsi::query()
            ->with('coa')
            ->orderBy('urutan')
            ->orderBy('nama_deskripsi')
            ->get();
        $itemsById = $items->keyBy('id_deskripsi');
        $reportItems = ['CASH_IN' => [], 'CASH_OUT' => []];
        $actualByItem = [];

        $startDate = now()->setDate($tahun, $bulan, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth()->endOfDay();
        $weekRanges = $this->weekRanges((int) $endDate->day);
        $transactions = Transaksi::query()
            ->with('details')
            ->where('tgl_transaksi', '>=', $startDate->toDateString())
            ->where('tgl_transaksi', '<', $endDate->copy()->addDay()->toDateString())
            ->whereNotNull('id_deskripsi')
            ->get();

        foreach ($transactions as $transaction) {
            $item = $itemsById->get($transaction->id_deskripsi);
            if (! $item) {
                continue;
            }

            $sourceDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa
            );
            $amount = (float) ($item->kategori === 'CASH_IN' ? $sourceDetail?->debit : $sourceDetail?->kredit);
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

        return [
            'items' => $reportItems,
            'totals' => $totals,
            'endingBalance' => $endingBalance,
            'weekRanges' => $this->weekRanges((int) $endDate->day),
        ];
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
