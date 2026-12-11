<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use App\Models\PeriodLock;
use App\Models\Transaksi;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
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
        $today = now();
        $period = $request->validate([
            'period_month' => ['nullable', 'integer', 'between:1,12'],
            'period_year' => ['nullable', 'integer', 'digits:4'],
        ]);
        $periodMonth = (int) ($period['period_month'] ?? $today->month);
        $periodYear = (int) ($period['period_year'] ?? $today->year);
        $monthStart = $today->copy()->startOfMonth();
        $year = (string) $today->year;
        $month = $today->month;

        $monthTransactions = Transaksi::query()
            ->whereBetween('tgl_transaksi', [$monthStart->toDateString(), $today->toDateString()]);
        $incomeStatementAccounts = ChartOfAccount::query()
            ->where(function ($query) {
                foreach (['4', '5', '6', '7', '8'] as $prefix) {
                    $query->orWhere('kode_akun', 'like', $prefix.'%');
                }
            })
            ->whereDoesntHave('children')
            ->get(['id_coa', 'kode_akun']);
        $incomeStatementDetails = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->join('coa', 'coa.id_coa', '=', 'detail_transaksi.id_coa')
            ->whereIn('detail_transaksi.id_coa', $incomeStatementAccounts->pluck('id_coa'))
            ->whereBetween('transaksi.tgl_transaksi', [$monthStart->toDateString(), $today->toDateString()])
            ->get([
                'transaksi.tgl_transaksi',
                'coa.kode_akun',
                'detail_transaksi.debit',
                'detail_transaksi.kredit',
            ]);
        $weekIncome = array_fill(0, 4, 0.0);
        $weekExpense = array_fill(0, 4, 0.0);
        $income = 0.0;
        $expense = 0.0;
        foreach ($incomeStatementDetails as $detail) {
            $day = (int) substr((string) $detail->tgl_transaksi, 8, 2);
            $weekIndex = $day <= 9 ? 0 : ($day <= 16 ? 1 : ($day <= 23 ? 2 : 3));
            $isIncomeAccount = in_array(substr((string) $detail->kode_akun, 0, 1), ['4', '7'], true);
            $amount = $isIncomeAccount
                ? (float) $detail->kredit - (float) $detail->debit
                : (float) $detail->debit - (float) $detail->kredit;

            if ($isIncomeAccount) {
                $income += $amount;
                $weekIncome[$weekIndex] += $amount;
            } else {
                $expense += $amount;
                $weekExpense[$weekIndex] += $amount;
            }
        }

        $budgets = Budget::query()
            ->with('deskripsi:id_deskripsi,id_coa,kategori,lini_usaha,allocation_section', 'deskripsi.coa:id_coa,kode_akun')
            ->where('tahun', $year)
            ->where('bulan', $month)
            ->get();
        $incomeBudget = (float) $budgets
            ->filter(fn (Budget $budget) => $budget->deskripsi?->kategori === 'CASH_IN')
            ->sum('total_anggaran');
        $expenseBudgets = $budgets
            ->filter(fn (Budget $budget) => $budget->deskripsi?->kategori === 'CASH_OUT')
            ->values();
        $expenseBudget = (float) $expenseBudgets->sum('total_anggaran');

        $cashAccountIds = ChartOfAccount::query()->cashSources()->pluck('id_coa');
        $bankAccountIds = ChartOfAccount::query()->bankSources()->pluck('id_coa');
        $accountIds = $cashAccountIds->merge($bankAccountIds)->unique()->values();
        $accountBalances = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereIn('detail_transaksi.id_coa', $accountIds)
            ->whereDate('transaksi.tgl_transaksi', '<=', $today->toDateString())
            ->select(
                'detail_transaksi.id_coa',
                DB::raw('SUM(detail_transaksi.debit) - SUM(detail_transaksi.kredit) as balance')
            )
            ->groupBy('detail_transaksi.id_coa')
            ->pluck('balance', 'id_coa');
        $cashBalance = (float) $cashAccountIds->sum(fn ($id) => (float) ($accountBalances[$id] ?? 0));
        $bankBalance = (float) $bankAccountIds->sum(fn ($id) => (float) ($accountBalances[$id] ?? 0));
        $totalBalance = $cashBalance + $bankBalance;

        $latestTransactions = (clone $monthTransactions)
            ->with(['sourceAccount:id_coa,kode_akun', 'details:id_detail,id_transaksi,id_coa,debit,kredit'])
            ->orderByDesc('tgl_transaksi')
            ->orderByDesc('id_transaksi')
            ->limit(5)
            ->get()
            ->map(function (Transaksi $transaction) {
                $sourceDetail = $transaction->details->first(
                    fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa
                );

                return [
                    'date' => $transaction->tgl_transaksi,
                    'fund' => $transaction->sumber_dana,
                    'coa' => $transaction->sourceAccount?->kode_akun ?? '-',
                    'description' => $transaction->deskripsi,
                    'debit' => (float) ($sourceDetail?->debit ?? 0),
                    'credit' => (float) ($sourceDetail?->kredit ?? 0),
                ];
            });
        $transactionCount = (clone $monthTransactions)->count();

        $weekActual = [0.0, 0.0, 0.0, 0.0];
        $expenseTransactions = (clone $monthTransactions)
            ->with([
                'budgetItem:id_deskripsi,id_coa,kategori,lini_usaha,allocation_section',
                'budgetItem.coa:id_coa,kode_akun',
                'details:id_detail,id_transaksi,id_coa,debit,kredit',
            ])
            ->get();
        $uniqueCoaMappingsByAccount = MasterDeskripsi::uniqueCoaMappingsByAccount();
        $allocationTotals = array_fill_keys(
            array_keys(MasterDeskripsi::ALLOCATION_SECTIONS),
            ['budget' => 0.0, 'actual' => 0.0]
        );
        foreach ($expenseBudgets as $budget) {
            $section = MasterDeskripsi::allocationSection(
                $budget->deskripsi?->coa?->kode_akun,
                $budget->deskripsi?->lini_usaha ?? MasterDeskripsi::DEFAULT_BUSINESS_LINE,
                $budget->deskripsi?->allocation_section
            );
            $allocationTotals[$section]['budget'] += (float) $budget->total_anggaran;
        }
        foreach ($expenseTransactions as $transaction) {
            $counterpartDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa !== (int) $transaction->id_sumber_coa
            );
            $budgetItem = $transaction->budgetItem;
            if ($budgetItem && $budgetItem->kategori !== 'CASH_OUT') {
                continue;
            }
            if (! $budgetItem && $counterpartDetail) {
                $mapping = $uniqueCoaMappingsByAccount[$counterpartDetail->id_coa] ?? null;
                $budgetItem = $mapping?->kategori === 'CASH_OUT' ? $mapping : null;
            }
            if (! $budgetItem || ! $counterpartDetail) {
                continue;
            }
            $day = (int) $transaction->tgl_transaksi->day;
            $weekIndex = $day <= 9 ? 0 : ($day <= 16 ? 1 : ($day <= 23 ? 2 : 3));
            $amount = (float) $counterpartDetail->debit - (float) $counterpartDetail->kredit;
            $weekActual[$weekIndex] += $amount;
            $section = MasterDeskripsi::allocationSection(
                $budgetItem->coa?->kode_akun,
                $budgetItem->lini_usaha ?? MasterDeskripsi::DEFAULT_BUSINESS_LINE,
                $budgetItem->allocation_section
            );
            $allocationTotals[$section]['actual'] += $amount;
        }

        $budgetRealizedExpense = array_sum($weekActual);
        $totalExpenseBudget = array_sum(array_column($allocationTotals, 'budget'));
        $totalClassifiedExpense = array_sum(array_column($allocationTotals, 'actual'));
        $allocationSummary = [];
        foreach (MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel) {
            $budgetPercentage = $totalExpenseBudget > 0
                ? round(($allocationTotals[$sectionCode]['budget'] / $totalExpenseBudget) * 100, 2)
                : 0.0;
            $actualPercentage = $totalClassifiedExpense > 0
                ? round(($allocationTotals[$sectionCode]['actual'] / $totalClassifiedExpense) * 100, 2)
                : null;
            $allocationSummary[$sectionCode] = [
                'label' => $sectionLabel,
                'budget' => round($allocationTotals[$sectionCode]['budget'], 2),
                'budget_percentage' => $budgetPercentage,
                'actual' => round($allocationTotals[$sectionCode]['actual'], 2),
                'actual_percentage' => $actualPercentage,
            ];
        }
        $allocationHasActual = array_sum(array_map(
            fn (array $totals) => abs((float) $totals['actual']),
            $allocationTotals
        )) > 0;
        $allocationActualPercentageAvailable = $totalClassifiedExpense > 0;
        $allocationAlerts = [];
        $allocationRatios = fn (string $key): array => [
            'OPERASIONAL' => $allocationSummary['OPERASIONAL'][$key],
            'OVERHEAD' => $allocationSummary['OVERHEAD'][$key],
            'INVESTASI' => $allocationSummary['INVESTASI'][$key],
        ];
        $checkAllocation = function (string $basis, array $ratios) use (&$allocationAlerts): void {
            if ($ratios['OPERASIONAL'] > 60) {
                $allocationAlerts[] = "{$basis}: Operasional melebihi batas maksimal 60%.";
            }
            if ($ratios['OVERHEAD'] < 15) {
                $allocationAlerts[] = "{$basis}: Overhead masih di bawah batas minimal 15%.";
            } elseif ($ratios['OVERHEAD'] > 20) {
                $allocationAlerts[] = "{$basis}: Overhead melebihi batas maksimal 20%.";
            }
            if ($ratios['INVESTASI'] < 15) {
                $allocationAlerts[] = "{$basis}: Investasi masih di bawah batas minimal 15%.";
            }
        };
        if ($totalExpenseBudget > 0) {
            $checkAllocation('Anggaran Laba Rugi', $allocationRatios('budget_percentage'));
        }
        if ($allocationActualPercentageAvailable) {
            $checkAllocation('Realisasi Laba Rugi', $allocationRatios('actual_percentage'));
        }
        $allocationTargets = [
            'OPERASIONAL' => ['min' => null, 'max' => 60, 'near' => 'max'],
            'OVERHEAD' => ['min' => 15, 'max' => 20, 'near' => 'max'],
            'INVESTASI' => ['min' => 15, 'max' => null, 'near' => 'min'],
        ];
        $allocationStatuses = [];
        foreach ($allocationTargets as $sectionCode => $target) {
            $getStatus = static function (?float $percentage) use ($target): string {
                if ($percentage === null) {
                    return 'unavailable';
                }

                if (($target['min'] !== null && $percentage < $target['min'])
                    || ($target['max'] !== null && $percentage > $target['max'])) {
                    return 'warning';
                }
                if ($target['near'] === 'max' && $percentage >= $target['max'] - 2) {
                    return 'near';
                }
                if ($target['near'] === 'min' && $percentage <= $target['min'] + 2) {
                    return 'near';
                }

                return 'ok';
            };
            $budgetStatus = $totalExpenseBudget > 0
                ? $getStatus($allocationSummary[$sectionCode]['budget_percentage'])
                : 'unavailable';
            $actualStatus = $allocationActualPercentageAvailable
                ? $getStatus($allocationSummary[$sectionCode]['actual_percentage'])
                : 'unavailable';
            $status = $budgetStatus === 'warning' || $actualStatus === 'warning'
                ? 'warning'
                : ($budgetStatus === 'near' || $actualStatus === 'near'
                    ? 'near'
                    : ($actualStatus === 'ok'
                        ? 'ok'
                        : ($budgetStatus === 'ok' ? 'budget-only' : 'unavailable')));

            $allocationStatuses[$sectionCode] = [
                'budget' => $budgetStatus,
                'actual' => $actualStatus,
                'status' => $status,
                'status_label' => match ($status) {
                'warning' => 'PERINGATAN',
                'near' => 'MENDEKATI BATAS',
                'ok' => 'DALAM BATAS',
                'budget-only' => 'ANGGARAN SESUAI',
                default => '',
                },
            ];
        }
        $profitLoss = round($income - $expense, 2);
        $periodLock = PeriodLock::query()
            ->where('month', $periodMonth)
            ->where('year', $periodYear)
            ->first();

        return view('dashboard', [
            'monthName' => self::MONTHS[$month],
            'income' => $income,
            'incomeBudget' => $incomeBudget,
            'incomeRemaining' => $incomeBudget - $income,
            'expense' => $expense,
            'expenseBudget' => $expenseBudget,
            'expenseRemaining' => $expenseBudget - $expense,
            'profitLoss' => $profitLoss,
            'cashBalance' => $cashBalance,
            'bankBalance' => $bankBalance,
            'totalBalance' => $totalBalance,
            'budgetAbsorption' => $expenseBudget > 0 ? round(($budgetRealizedExpense / $expenseBudget) * 100) : 0,
            'budgetRealizedExpense' => $budgetRealizedExpense,
            'allocationSummary' => $allocationSummary,
            'allocationStatuses' => $allocationStatuses,
            'allocationAlerts' => $allocationAlerts,
            'allocationHasBudget' => $totalExpenseBudget > 0,
            'allocationHasActual' => $allocationHasActual,
            'allocationActualPercentageAvailable' => $allocationActualPercentageAvailable,
            'latestTransactions' => $latestTransactions,
            'monthlyTransactionCount' => $transactionCount,
            'incomeCompact' => $this->formatCompactRupiah($income),
            'expenseCompact' => $this->formatCompactRupiah($expense),
            'profitLossCompact' => $this->formatCompactRupiah($income - $expense),
            'totalBalanceCompact' => $this->formatCompactRupiah($totalBalance),
            'chartLabels' => ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
            'chartIncome' => $weekIncome,
            'chartExpenses' => $weekExpense,
            'chartProfitLoss' => array_map(
                fn (float $weeklyIncome, float $weeklyExpense): float => $weeklyIncome - $weeklyExpense,
                $weekIncome,
                $weekExpense
            ),
            'periodLock' => $periodLock,
            'periodMonth' => $periodMonth,
            'periodMonthName' => self::MONTHS[$periodMonth],
            'periodYear' => $periodYear,
            'periodYears' => range($today->year - 2, $today->year + 2),
        ]);
    }

    public function togglePeriodLock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'digits:4'],
            'is_closed' => ['required', 'boolean'],
        ]);

        $isClosed = (bool) $data['is_closed'];
        PeriodLock::updateOrCreate(
            [
                'month' => $data['month'],
                'year' => $data['year'],
            ],
            [
                'is_closed' => $isClosed,
                'closed_by' => $isClosed ? Auth::id() : null,
                'closed_at' => $isClosed ? now() : null,
            ]
        );

        $monthName = self::MONTHS[$data['month']];
        ActivityLog::record(
            'update',
            ($isClosed ? 'Menutup' : 'Membuka')
            ." periode {$monthName} {$data['year']}."
        );

        return redirect()->route('dashboard', [
            'period_month' => $data['month'],
            'period_year' => $data['year'],
        ])->with(
            'success',
            $isClosed
                ? "Periode {$monthName} {$data['year']} berhasil ditutup."
                : "Periode {$monthName} {$data['year']} berhasil dibuka."
        );
    }

    private function formatCompactRupiah(float $amount): string
    {
        $units = [
            1_000_000_000_000_000 => 'qd',
            1_000_000_000_000 => 't',
            1_000_000_000 => 'm',
            1_000_000 => 'jt',
            1_000 => 'rb',
        ];
        $negative = $amount < 0;
        $amount = abs($amount);

        foreach ($units as $divisor => $suffix) {
            if ($amount >= $divisor) {
                $value = round($amount / $divisor, 2);
                if ($value >= 1000 && $divisor > 1_000) {
                    $divisor *= 1000;
                    $suffix = $units[$divisor];
                    $value = round($amount / $divisor, 2);
                }

                $formatted = rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');

                return ($negative ? '-' : '').'Rp'.$formatted.$suffix;
            }
        }

        return ($negative ? '-' : '').'Rp'.number_format($amount, 0, ',', '.');
    }
}
