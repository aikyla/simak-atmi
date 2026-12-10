<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Support\FinancialReportPeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\Response;

class NeracaController extends Controller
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
        return view('laporan.neraca', $this->report($request));
    }

    public function exportExcel(Request $request): Response
    {
        $report = $this->report($request);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Neraca');
        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A1', 'Laporan Neraca');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->mergeCells('A2:B2');
        $sheet->setCellValue('A2', $report['period']);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $summaryLabels = [
            3 => ['Total Aset', 'TOTAL ASET (TOTAL ASSETS)'],
            4 => ['Total Liabilities', 'TOTAL LIABILITAS (TOTAL LIABILITIES)'],
            5 => ['Total Equities', 'TOTAL EKUITAS (TOTAL EQUITIES)'],
        ];
        foreach ($summaryLabels as $rowNumber => [$label]) {
            $sheet->setCellValue('A'.$rowNumber, $label);
            $sheet->getStyle('A'.$rowNumber)->getFont()->setBold(true);
        }
        $sheet->setCellValue('A6', 'Balance Difference');
        $sheet->setCellValue('B6', '=ROUND(B3-B4-B5,2)');
        $sheet->setCellValue('A7', 'Balance Check');
        $sheet->setCellValue('B7', '=IF(B6=0,"BALANCED","NOT BALANCED")');
        $sheet->getStyle('A6:A7')->getFont()->setBold(true);
        $sheet->getStyle('B3:B6')->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]("Rp" #,##0.00)');
        $sheet->getStyle('B3:B6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $headerRow = 8;
        $sheet->fromArray(['Chart of Accounts', 'Saldo'], null, 'A'.$headerRow);
        $sheet->getStyle("A{$headerRow}:B{$headerRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FBAA19'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $dataStartRow = $headerRow + 1;
        $currentEarningsRow = null;
        $sectionDetailRows = [];
        $sectionTotals = [];
        $activeSection = null;

        foreach ($report['allRows'] as $index => $row) {
            $rowNumber = $dataStartRow + $index;
            $labelCell = 'A'.$rowNumber;
            $amountCell = 'B'.$rowNumber;
            $sheet->setCellValue($labelCell, $row['label']);
            $sheet->getStyle($labelCell)->getAlignment()->setIndent(min((int) $row['depth'], 6));

            $fill = match ($row['type']) {
                'section' => 'D1D5DB',
                'group' => 'F3F4F6',
                'total' => 'E5E7EB',
                'final' => 'FBAA19',
                default => null,
            };
            if ($fill !== null) {
                $sheet->getStyle("A{$rowNumber}:B{$rowNumber}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $fill],
                    ],
                ]);
            }

            if ($row['type'] === 'section') {
                $activeSection = match ($row['label']) {
                    'ASET (ASSETS)' => 'assets',
                    'LIABILITAS (LIABILITIES)' => 'liabilities',
                    'EKUITAS (EQUITIES)' => 'equities',
                    default => null,
                };
                if ($activeSection !== null) {
                    $sectionDetailRows[$activeSection] = [];
                }
            } elseif ($row['type'] === 'group') {
                $childRows = [];
                for ($childIndex = $index + 1; $childIndex < count($report['allRows']); $childIndex++) {
                    if ((int) $report['allRows'][$childIndex]['depth'] <= (int) $row['depth']) {
                        break;
                    }
                    if ((int) $report['allRows'][$childIndex]['depth'] === (int) $row['depth'] + 1) {
                        $childRows[] = $dataStartRow + $childIndex;
                    }
                }
                $sheet->setCellValue($amountCell, $childRows === []
                    ? '=0'
                    : '=ROUND(SUM('.implode(',', array_map(fn (int $childRow) => 'B'.$childRow, $childRows)).'),2)');
            } elseif ($row['label'] === 'Laba / (Rugi) Periode Berjalan') {
                $currentEarningsRow = $rowNumber;
            } elseif ($row['type'] === 'detail' && $activeSection !== null) {
                $sectionDetailRows[$activeSection][] = $rowNumber;
                $sheet->setCellValue($amountCell, (float) $row['amount']);
            } elseif ($row['type'] === 'total') {
                $sectionName = match ($row['label']) {
                    'TOTAL ASET (TOTAL ASSETS)' => 'assets',
                    'TOTAL LIABILITAS (TOTAL LIABILITIES)' => 'liabilities',
                    'TOTAL EKUITAS (TOTAL EQUITIES)' => 'equities',
                    default => null,
                };
                if ($sectionName !== null) {
                    $sectionTotals[$sectionName] = $rowNumber;
                    $detailRefs = array_map(fn (int $detailRow) => 'B'.$detailRow, $sectionDetailRows[$sectionName] ?? []);
                    if ($sectionName === 'equities' && $currentEarningsRow !== null) {
                        $detailRefs[] = 'B'.$currentEarningsRow;
                    }
                    $sheet->setCellValue($amountCell, $detailRefs === []
                        ? '=0'
                        : '=ROUND(SUM('.implode(',', $detailRefs).'),2)');
                }
            } elseif ($row['type'] === 'final') {
                $sheet->setCellValue(
                    $amountCell,
                    '=ROUND(B'.($sectionTotals['liabilities'] ?? $rowNumber).'+B'.($sectionTotals['equities'] ?? $rowNumber).',2)'
                );
            }

            if ($row['amount'] !== null || in_array($row['type'], ['group', 'total', 'final'], true)) {
                $sheet->getStyle($amountCell)->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]("Rp" #,##0.00)');
                $sheet->getStyle($amountCell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                if ($row['amount'] !== null && (float) $row['amount'] < 0) {
                    $sheet->getStyle($amountCell)->getFont()->getColor()->setRGB('DC2626');
                }
            }
        }

        $earningsSheet = $spreadsheet->createSheet();
        $earningsSheet->setTitle('Perhitungan Laba Rugi');
        $earningsSheet->fromArray(['Akun', 'Kontribusi Laba / Rugi'], null, 'A1');
        $earningsSheet->getStyle('A1:B1')->getFont()->setBold(true);
        $earningsRow = 2;
        foreach ($report['earningsComponents'] as $component) {
            $earningsSheet->setCellValue('A'.$earningsRow, $component['label']);
            $earningsSheet->setCellValue('B'.$earningsRow, $component['amount']);
            $earningsRow++;
        }
        $earningsTotalRow = $earningsRow;
        $earningsSheet->setCellValue('A'.$earningsTotalRow, 'TOTAL LABA / RUGI');
        $earningsSheet->setCellValue(
            'B'.$earningsTotalRow,
            $earningsRow > 2 ? '=ROUND(SUM(B2:B'.($earningsRow - 1).'),2)' : '=0'
        );
        $earningsSheet->getStyle("A{$earningsTotalRow}:B{$earningsTotalRow}")->getFont()->setBold(true);
        $earningsSheet->getStyle('B2:B'.$earningsTotalRow)->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]("Rp" #,##0.00)');
        $earningsSheet->getColumnDimension('A')->setAutoSize(true);
        $earningsSheet->getColumnDimension('B')->setAutoSize(true);

        if ($currentEarningsRow !== null) {
            $sheet->setCellValue('B'.$currentEarningsRow, "='Perhitungan Laba Rugi'!B{$earningsTotalRow}");
        }
        foreach ($summaryLabels as $rowNumber => [, $totalLabel]) {
            $totalRow = null;
            foreach ($report['allRows'] as $index => $row) {
                if ($row['label'] === $totalLabel) {
                    $totalRow = $dataStartRow + $index;
                    break;
                }
            }
            if ($totalRow !== null) {
                $sheet->setCellValue('B'.$rowNumber, '=B'.$totalRow);
            }
        }
        $sheet->getStyle('A1:B'.($dataStartRow + count($report['allRows']) - 1))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(72);
        $sheet->getColumnDimension('B')->setWidth(24);
        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xls($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'neraca-'.$report['tanggalAkhir'].'.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    private function report(Request $request): array
    {
        $filters = $request->validate([
            'bulan' => ['sometimes', 'integer', 'between:1,12'],
            'tahun' => ['sometimes', 'integer', 'between:1900,2100'],
            'tanggal' => ['sometimes', 'date_format:Y-m-d'],
            'tanggal_mulai' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);

        $today = now()->startOfDay();
        if (isset($filters['tanggal_mulai']) || isset($filters['tanggal_akhir'])) {
            if (empty($filters['tanggal_mulai']) || empty($filters['tanggal_akhir'])) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Isi tanggal mulai dan tanggal akhir untuk laporan.',
                ]);
            }

            $startDate = Carbon::createFromFormat('Y-m-d', $filters['tanggal_mulai'])->toDateString();
            $endDate = Carbon::createFromFormat('Y-m-d', $filters['tanggal_akhir'])->toDateString();
        } elseif (isset($filters['tanggal'])) {
            $startDate = $filters['tanggal'];
            $endDate = $filters['tanggal'];
        } elseif (isset($filters['bulan']) || isset($filters['tahun'])) {
            $month = (int) ($filters['bulan'] ?? $today->month);
            $year = (int) ($filters['tahun'] ?? $today->year);
            $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        } else {
            $startDate = $today->copy()->startOfMonth()->toDateString();
            $endDate = $today->toDateString();
        }

        if (Carbon::parse($startDate)->greaterThan(Carbon::parse($endDate))) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Tanggal mulai tidak boleh melewati tanggal akhir.',
                'tanggal_akhir' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            ]);
        }

        $asOfDate = Carbon::parse($endDate);
        $month = $asOfDate->month;
        $year = $asOfDate->year;

        $balances = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->where('transaksi.tgl_transaksi', '<=', $endDate)
            ->select(
                'detail_transaksi.id_coa',
                DB::raw('SUM(detail_transaksi.debit) as total_debit'),
                DB::raw('SUM(detail_transaksi.kredit) as total_kredit')
            )
            ->groupBy('detail_transaksi.id_coa')
            ->get()
            ->keyBy('id_coa');

        $accounts = ChartOfAccount::query()
            ->where(function ($query) {
                foreach (range(1, 8) as $prefix) {
                    $query->orWhere('kode_akun', 'like', $prefix.'%');
                }
            })
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun', 'id_ortu', 'normal_balance', 'opening_balance']);
        $accountBalances = $this->buildAccountBalances($accounts, $balances);

        $assetAccounts = $accounts->filter(fn (ChartOfAccount $account) => str_starts_with($account->kode_akun, '1'))->values();
        $liabilityAccounts = $accounts->filter(fn (ChartOfAccount $account) => str_starts_with($account->kode_akun, '2'))->values();
        $equityAccounts = $accounts->filter(fn (ChartOfAccount $account) => str_starts_with($account->kode_akun, '3'))->values();

        $earningsComponents = $this->currentYearEarningsComponents($accounts, $year, $endDate);
        $totals = [
            'assets' => $this->totalBalance($assetAccounts, $accountBalances),
            'liabilities' => $this->totalBalance($liabilityAccounts, $accountBalances),
            'posted_equities' => $this->totalBalance($equityAccounts, $accountBalances),
            'current_earnings' => round(array_sum(array_column($earningsComponents, 'amount')), 2),
        ];
        $totals['equities'] = round($totals['posted_equities'] + $totals['current_earnings'], 2);
        $totals['liabilities_and_equities'] = round($totals['liabilities'] + $totals['equities'], 2);
        $totals['balance_difference'] = round($totals['assets'] - $totals['liabilities_and_equities'], 2);
        $totals['is_balanced'] = $totals['balance_difference'] === 0.0;

        $rows = [
            ['label' => 'ASET (ASSETS)', 'amount' => null, 'type' => 'section', 'depth' => 0],
        ];
        $rows = array_merge($rows, $this->accountRows($assetAccounts, $accountBalances));
        $rows[] = ['label' => 'TOTAL ASET (TOTAL ASSETS)', 'amount' => $totals['assets'], 'type' => 'total', 'depth' => 0];
        $rows[] = ['label' => 'LIABILITAS (LIABILITIES)', 'amount' => null, 'type' => 'section', 'depth' => 0];
        $rows = array_merge($rows, $this->accountRows($liabilityAccounts, $accountBalances));
        $rows[] = ['label' => 'TOTAL LIABILITAS (TOTAL LIABILITIES)', 'amount' => $totals['liabilities'], 'type' => 'total', 'depth' => 0];
        $rows[] = ['label' => 'EKUITAS (EQUITIES)', 'amount' => null, 'type' => 'section', 'depth' => 0];
        $rows = array_merge($rows, $this->accountRows($equityAccounts, $accountBalances));
        $rows[] = ['label' => 'Laba / (Rugi) Periode Berjalan', 'amount' => $totals['current_earnings'], 'type' => 'detail', 'depth' => 1];
        $rows[] = ['label' => 'TOTAL EKUITAS (TOTAL EQUITIES)', 'amount' => $totals['equities'], 'type' => 'total', 'depth' => 0];
        $rows[] = ['label' => 'TOTAL LIABILITAS DAN EKUITAS', 'amount' => $totals['liabilities_and_equities'], 'type' => 'final', 'depth' => 0];

        $years = DB::table('transaksi')
            ->select('tgl_transaksi')
            ->distinct()
            ->orderBy('tgl_transaksi')
            ->pluck('tgl_transaksi')
            ->map(fn ($date) => (int) substr((string) $date, 0, 4))
            ->filter(fn ($dateYear) => $dateYear >= 1900 && $dateYear <= 2100)
            ->push(now()->year, $year)
            ->unique()
            ->sortDesc()
            ->values();

        $period = 'Posisi saldo kumulatif per '.FinancialReportPeriod::formatDate($asOfDate);

        return [
            'month' => $month,
            'year' => $year,
            'months' => self::MONTHS,
            'years' => $years,
            'totals' => $totals,
            'rows' => collect($rows),
            'allRows' => $rows,
            'tanggalMulai' => $startDate,
            'tanggalAkhir' => $asOfDate->toDateString(),
            'period' => $period,
            'earningsComponents' => $earningsComponents,
        ];
    }

    private function totalBalance(Collection $accounts, Collection $balances): float
    {
        return round($accounts
            ->filter(fn (ChartOfAccount $account) => ! $this->hasChildren($account, $accounts))
            ->sum(fn (ChartOfAccount $account) => (float) ($balances->get($account->id_coa) ?? 0)), 2);
    }

    private function accountRows(Collection $accounts, Collection $balances): array
    {
        $accountsByParent = $accounts->groupBy('id_ortu');
        $rows = [];
        $append = function (ChartOfAccount $account, int $depth) use (&$append, &$rows, $accountsByParent, $balances): void {
            $children = $accountsByParent->get($account->id_coa, collect());
            $amount = (float) ($balances->get($account->id_coa) ?? 0);
            $rows[] = [
                'label' => $account->nama_akun,
                'amount' => $children->isEmpty() || $amount !== 0.0 ? $amount : null,
                'account_id' => $account->id_coa,
                'type' => $children->isEmpty() ? 'detail' : 'group',
                'depth' => min($depth, 6),
            ];

            foreach ($children as $child) {
                $append($child, $depth + 1);
            }
        };

        foreach ($accountsByParent->get(null, collect()) as $root) {
            $append($root, 0);
        }

        return $rows;
    }

    private function buildAccountBalances(Collection $accounts, Collection $transactions): Collection
    {
        $childrenByParent = $accounts->groupBy('id_ortu');
        $balances = collect();
        $calculate = function (ChartOfAccount $account) use (&$calculate, $childrenByParent, $transactions, &$balances): float {
            $children = $childrenByParent->get($account->id_coa, collect());
            if ($children->isNotEmpty()) {
                $total = $children->sum(fn (ChartOfAccount $child) => $calculate($child));
            } else {
                $amount = $transactions->get($account->id_coa);
                $debit = (float) ($amount->total_debit ?? 0);
                $credit = (float) ($amount->total_kredit ?? 0);
                $movement = $account->accounting_normal_balance === 'CREDIT'
                    ? $credit - $debit
                    : $debit - $credit;
                $total = (float) $account->opening_balance + $movement;
            }

            $balances->put($account->id_coa, round($total, 2));
            return $total;
        };

        foreach ($accounts as $account) {
            $calculate($account);
        }

        return $balances;
    }

    private function hasChildren(ChartOfAccount $account, Collection $accounts): bool
    {
        return $accounts->contains(fn (ChartOfAccount $child) => (int) $child->id_ortu === (int) $account->id_coa);
    }

    private function currentYearEarningsComponents(Collection $accounts, int $year, string $endDate): array
    {
        $periodBalances = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereBetween('transaksi.tgl_transaksi', [Carbon::create($year, 1, 1)->toDateString(), $endDate])
            ->select(
                'detail_transaksi.id_coa',
                DB::raw('SUM(detail_transaksi.debit) as total_debit'),
                DB::raw('SUM(detail_transaksi.kredit) as total_kredit')
            )
            ->groupBy('detail_transaksi.id_coa')
            ->get()
            ->keyBy('id_coa');

        $components = [];
        foreach ($accounts as $account) {
            if ($this->hasChildren($account, $accounts)) {
                continue;
            }
            $prefix = $account->kode_akun[0];
            $amount = $periodBalances->get($account->id_coa);
            $debit = (float) ($amount->total_debit ?? 0);
            $credit = (float) ($amount->total_kredit ?? 0);

            if (in_array($prefix, ['4', '7'], true)) {
                $contribution = (float) $account->opening_balance + $credit - $debit;
            } elseif (in_array($prefix, ['5', '6', '8'], true)) {
                $contribution = -((float) $account->opening_balance + $debit - $credit);
            } else {
                continue;
            }

            $components[] = [
                'label' => $account->kode_akun.' - '.$account->nama_akun,
                'amount' => $contribution,
            ];
        }

        return $components;
    }
}
