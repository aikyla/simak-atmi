<?php

namespace App\Http\Controllers;

use App\Exports\LabaRugiExport;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use App\Support\FinancialReportPeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LabaRugiController extends Controller
{
    private const TAX_ACCOUNT_CODE = '6.260.200';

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
        $report = $this->report($request);

        return view('laporan.laba-rugi', $report);
    }

    public function exportExcel(Request $request, LabaRugiExport $export)
    {
        $report = $this->report($request);

        return $export->download($report);
    }

    private function report(Request $request): array
    {
        $period = FinancialReportPeriod::resolve($request);
        $filters = $request->validate([
            'lini' => ['sometimes', 'in:ALL,TRAINING,EDUKASI,PRODUKSI,ARS'],
        ]);

        $month = $period['month'];
        $year = $period['year'];
        $businessLine = $filters['lini'] ?? 'ALL';
        $startDate = $period['start'];
        $endDate = $period['end'];

        $accountAmounts = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereBetween('transaksi.tgl_transaksi', [$startDate, $endDate])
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
                foreach (['4', '5', '6', '7', '8'] as $prefix) {
                    $query->orWhere('kode_akun', 'like', $prefix.'%');
                }
            })
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun', 'id_ortu']);

        $groups = [
            'revenue' => [
                'title' => 'PENDAPATAN OPERASIONAL (OPERATING REVENUE)',
                'prefix' => '4',
                'expense' => false,
            ],
            'cost_of_sales' => [
                'title' => 'HARGA POKOK PENJUALAN / PENDIDIKAN (COST OF GOODS SOLD)',
                'prefix' => '5',
                'expense' => true,
            ],
            'operating_expenses' => [
                'title' => 'BEBAN OPERASIONAL (OPERATING EXPENSES)',
                'prefix' => '6',
                'expense' => true,
            ],
            'other_income' => [
                'title' => 'PENDAPATAN NON OPERASIONAL (OTHER INCOME)',
                'prefix' => '7',
                'expense' => false,
            ],
            'other_expenses' => [
                'title' => 'BEBAN NON OPERASIONAL (OTHER EXPENSES)',
                'prefix' => '8',
                'expense' => true,
            ],
        ];

        $totals = [
            'revenue' => 0,
            'cost_of_sales' => 0,
            'operating_expenses' => 0,
            'other_income' => 0,
            'other_expenses' => 0,
            'tax' => 0,
        ];
        $rows = [];

        foreach ($groups as $key => $group) {
            $sectionAccounts = $accounts
                ->filter(fn (ChartOfAccount $account) => str_starts_with($account->kode_akun, $group['prefix']))
                ->reject(fn (ChartOfAccount $account) => $key === 'operating_expenses'
                    && $this->isTaxAccount($account->kode_akun))
                ->values();
            $sectionBalances = $this->buildAccountBalances(
                $sectionAccounts,
                $accountAmounts,
                $group['expense']
            );

            $totals[$key] = $sectionAccounts
                ->filter(fn (ChartOfAccount $account) => ! $this->hasChildren($account, $sectionAccounts))
                ->sum(fn (ChartOfAccount $account) => (float) ($sectionBalances->get($account->id_coa) ?? 0));
            $totals[$key] = round($totals[$key], 2);

            $rows[] = ['label' => $group['title'], 'amount' => null, 'type' => 'section', 'depth' => 0];
            $rows = array_merge($rows, $this->accountRows($sectionAccounts, $sectionBalances));
            $rows[] = [
                'label' => 'TOTAL '.match ($key) {
                    'revenue' => 'PENDAPATAN OPERASIONAL',
                    'cost_of_sales' => 'HARGA POKOK',
                    'operating_expenses' => 'BEBAN OPERASIONAL',
                    'other_income' => 'PENDAPATAN NON OPERASIONAL',
                    default => 'BEBAN NON OPERASIONAL',
                },
                'amount' => $totals[$key],
                'type' => 'subtotal',
                'depth' => 0,
            ];

            if ($key === 'cost_of_sales') {
                $totals['gross_profit'] = round($totals['revenue'] - $totals['cost_of_sales'], 2);
                $rows[] = ['label' => 'LABA / RUGI KOTOR (GROSS PROFIT)', 'amount' => $totals['gross_profit'], 'type' => 'total', 'depth' => 0];
            } elseif ($key === 'operating_expenses') {
                $totals['operating_income'] = round($totals['gross_profit'] - $totals['operating_expenses'], 2);
                $rows[] = ['label' => 'LABA / RUGI OPERASIONAL (INCOME FROM OPERATION)', 'amount' => $totals['operating_income'], 'type' => 'total', 'depth' => 0];
            }
        }

        $taxAccounts = $accounts->filter(fn (ChartOfAccount $account) => $this->isTaxAccount($account->kode_akun));
        $taxBalances = $this->buildAccountBalances($taxAccounts, $accountAmounts, true);
        $totals['tax'] = $taxAccounts
            ->filter(fn (ChartOfAccount $account) => ! $this->hasChildren($account, $taxAccounts))
            ->sum(fn (ChartOfAccount $account) => (float) ($taxBalances->get($account->id_coa) ?? 0));
        $totals['tax'] = round($totals['tax'], 2);

        $totals['net_other'] = round($totals['other_income'] - $totals['other_expenses'], 2);
        $totals['income_before_tax'] = round($totals['operating_income'] + $totals['net_other'], 2);
        $totals['net_income'] = round($totals['income_before_tax'] - $totals['tax'], 2);

        $rows[] = ['label' => 'TOTAL PENDAPATAN & BEBAN NON OPERASIONAL (NET)', 'amount' => $totals['net_other'], 'type' => 'total', 'depth' => 0];
        $rows[] = ['label' => 'LABA / RUGI BERSIH SEBELUM PAJAK (EBT)', 'amount' => $totals['income_before_tax'], 'type' => 'total', 'depth' => 0];
        if ($taxAccounts->isEmpty()) {
            $rows[] = ['label' => 'Pajak Penghasilan (PPh Final)', 'amount' => $totals['tax'], 'type' => 'detail', 'depth' => 1];
        } else {
            foreach ($taxAccounts as $account) {
                $rows[] = [
                    'label' => $account->nama_akun,
                    'amount' => (float) ($taxBalances->get($account->id_coa) ?? 0),
                    'type' => 'detail',
                    'depth' => 1,
                    'account_id' => $account->id_coa,
                ];
            }
        }
        $rows[] = ['label' => 'LABA / RUGI BERSIH SETELAH PAJAK', 'amount' => $totals['net_income'], 'type' => 'final', 'depth' => 0];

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

        $businessLineReport = $businessLine !== 'ALL'
            ? $this->businessLineReport($businessLine, $period['months'], $startDate, $endDate)
            : null;
        $monthlySummary = $businessLine === 'ALL'
            ? $this->monthlyIncomeStatementSummary($accounts, $period['months'])
            : $businessLineReport['monthlySummary'];

        return [
            'month' => $month,
            'year' => $year,
            'displayLine' => $businessLine,
            'months' => self::MONTHS,
            'years' => $years,
            'totals' => $totals,
            'rows' => collect($rows),
            'allRows' => $rows,
            'tanggalMulai' => $startDate,
            'tanggalAkhir' => $endDate,
            'period' => $period['period'],
            'monthlySummary' => $monthlySummary,
            'businessLines' => MasterDeskripsi::BUSINESS_LINES,
            'businessLineReport' => $businessLineReport,
        ];
    }

    private function businessLineReport(string $businessLine, array $months, string $startDate, string $endDate): array
    {
        $items = MasterDeskripsi::query()
            ->with('coa:id_coa,kode_akun,nama_akun')
            ->where('lini_usaha', $businessLine)
            ->whereNotNull('id_coa')
            ->orderBy('urutan')
            ->orderBy('nama_deskripsi')
            ->get();
        $itemIds = $items->pluck('id_deskripsi');
        $budgetQuery = Budget::query()
            ->whereIn('id_deskripsi', $itemIds)
            ->where(function ($query) use ($months) {
                foreach ($months as $monthPeriod) {
                    $query->orWhere(function ($monthQuery) use ($monthPeriod) {
                        $monthQuery->where('tahun', (string) $monthPeriod['year'])
                            ->where('bulan', $monthPeriod['month']);
                    });
                }
            });
        $budgetRecords = $budgetQuery->get();
        $budgets = $budgetRecords->groupBy('id_deskripsi');
        $budgetsByMonth = [];
        foreach ($budgetRecords as $budgetRecord) {
            $monthKey = $budgetRecord->tahun.'-'.str_pad((string) $budgetRecord->bulan, 2, '0', STR_PAD_LEFT);
            $budgetsByMonth[$monthKey][$budgetRecord->id_deskripsi] = $budgetRecord;
        }
        $itemsById = $items->keyBy('id_deskripsi');
        $uniqueCoaMappingsByAccount = MasterDeskripsi::uniqueCoaMappingsByAccount();
        $transactions = DB::table('transaksi')
            ->join('detail_transaksi as source_detail', function ($join) {
                $join->on('source_detail.id_transaksi', '=', 'transaksi.id_transaksi')
                    ->on('source_detail.id_coa', '=', 'transaksi.id_sumber_coa');
            })
            ->join('detail_transaksi as counterpart_detail', function ($join) {
                $join->on('counterpart_detail.id_transaksi', '=', 'transaksi.id_transaksi')
                    ->whereColumn('counterpart_detail.id_coa', '!=', 'transaksi.id_sumber_coa');
            })
            ->whereBetween('transaksi.tgl_transaksi', [$startDate, $endDate])
            ->get([
                'transaksi.tgl_transaksi',
                'transaksi.id_deskripsi',
                'counterpart_detail.id_coa as counterpart_coa_id',
                'counterpart_detail.debit as counterpart_debit',
                'counterpart_detail.kredit as counterpart_credit',
            ]);
        $actualByItem = [];
        $actualByItemByMonth = [];

        foreach ($transactions as $transaction) {
            if ($transaction->id_deskripsi !== null) {
                $item = $itemsById->get($transaction->id_deskripsi);
            } else {
                $mapping = $uniqueCoaMappingsByAccount[$transaction->counterpart_coa_id] ?? null;
                $item = $mapping ? $itemsById->get($mapping->id_deskripsi) : null;
            }
            if (! $item) {
                continue;
            }

            $amount = $item->kategori === 'CASH_IN'
                ? (float) $transaction->counterpart_credit - (float) $transaction->counterpart_debit
                : (float) $transaction->counterpart_debit - (float) $transaction->counterpart_credit;
            $actualByItem[$item->id_deskripsi] = ($actualByItem[$item->id_deskripsi] ?? 0) + $amount;
            $monthKey = Carbon::parse($transaction->tgl_transaksi)->format('Y-m');
            $actualByItemByMonth[$monthKey][$item->id_deskripsi] =
                ($actualByItemByMonth[$monthKey][$item->id_deskripsi] ?? 0) + $amount;
        }

        $budgetAmountFor = static fn (?Budget $budget): float => round(
            (float) ($budget?->minggu_1 ?? 0)
            + (float) ($budget?->minggu_2 ?? 0)
            + (float) ($budget?->minggu_3 ?? 0)
            + (float) ($budget?->minggu_4 ?? 0),
            2
        );
        $incomeTotals = ['budget' => 0.0, 'actual' => 0.0];
        $incomeItems = [];
        $expenseTotals = [];
        $expenseItems = [];

        foreach (MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel) {
            $expenseTotals[$sectionCode] = ['budget' => 0.0, 'actual' => 0.0];
            $expenseItems[$sectionCode] = [];
        }

        foreach ($items as $item) {
            $budgetAmount = round($budgets->get($item->id_deskripsi, collect())
                ->sum(fn (Budget $budget) => $budgetAmountFor($budget)), 2);
            $isIncome = $item->kategori === 'CASH_IN';
            $actualAmount = round((float) ($actualByItem[$item->id_deskripsi] ?? 0), 2);
            $sectionCode = $isIncome
                ? null
                : MasterDeskripsi::allocationSection(
                    $item->coa?->kode_akun,
                    $businessLine,
                    $item->allocation_section
                );
            $row = [
                'label' => $item->nama_deskripsi,
                'kode_akun' => $item->coa?->kode_akun ?? '-',
                'type' => 'detail',
                'depth' => 1,
                'account_id' => $item->id_coa,
                'budget' => $budgetAmount,
                'actual' => $actualAmount,
                'remaining' => round($budgetAmount - $actualAmount, 2),
                'percentage' => $this->realizationPercentage($actualAmount, $budgetAmount),
            ];

            if ($isIncome) {
                $incomeTotals['budget'] += $budgetAmount;
                $incomeTotals['actual'] += $actualAmount;
                $incomeItems[] = $row;
                continue;
            }

            $expenseItems[$sectionCode][] = $row;
            $expenseTotals[$sectionCode]['budget'] += $budgetAmount;
            $expenseTotals[$sectionCode]['actual'] += $actualAmount;
        }

        $totalExpenseBudget = round(array_sum(array_column($expenseTotals, 'budget')), 2);
        $totalExpenseActual = round(array_sum(array_column($expenseTotals, 'actual')), 2);
        $rows = [];
        $rows[] = ['label' => 'PENDAPATAN', 'type' => 'section', 'depth' => 0];
        foreach ($incomeItems as $itemRow) {
            $rows[] = $itemRow;
        }
        $incomeTotals['budget'] = round($incomeTotals['budget'], 2);
        $incomeTotals['actual'] = round($incomeTotals['actual'], 2);
        $rows[] = $this->lineSubtotal(
            'TOTAL PENDAPATAN',
            $incomeTotals['budget'],
            $incomeTotals['actual'],
            'subtotal',
            $this->realizationPercentage($incomeTotals['actual'], $incomeTotals['budget'])
        );

        $rows[] = ['label' => 'PENGELUARAN', 'type' => 'section', 'depth' => 0];
        foreach (MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel) {
            $sectionBudget = round($expenseTotals[$sectionCode]['budget'], 2);
            $sectionActual = round($expenseTotals[$sectionCode]['actual'], 2);
            $rows[] = ['label' => $sectionLabel, 'type' => 'group', 'depth' => 0];
            foreach ($expenseItems[$sectionCode] as $itemRow) {
                $rows[] = $itemRow;
            }
            $sectionPercentage = $this->realizationPercentage($sectionActual, $sectionBudget);
            $rows[] = $this->lineSubtotal(
                'TOTAL '.$sectionLabel,
                $sectionBudget,
                $sectionActual,
                'subtotal',
                $sectionPercentage
            );
        }

        $profitLossBudget = round($incomeTotals['budget'] - $totalExpenseBudget, 2);
        $profitLossActual = round($incomeTotals['actual'] - $totalExpenseActual, 2);
        $rows[] = $this->lineSubtotal(
            'TOTAL BIAYA '.$businessLine,
            $totalExpenseBudget,
            $totalExpenseActual,
            'total',
            $this->realizationPercentage($totalExpenseActual, $totalExpenseBudget)
        );
        $rows[] = $this->lineSubtotal(
            'PROFIT / LOSS',
            $profitLossBudget,
            $profitLossActual,
            'final',
            $this->realizationPercentage($profitLossActual, $profitLossBudget)
        );

        $monthlySummary = [];
        foreach ($months as $monthPeriod) {
            $monthKey = $monthPeriod['year'].'-'.str_pad((string) $monthPeriod['month'], 2, '0', STR_PAD_LEFT);
            $monthIncomeBudget = 0.0;
            $monthIncomeActual = 0.0;
            $monthExpenseBudget = 0.0;
            $monthExpenseActual = 0.0;
            foreach ($items as $item) {
                $budget = $budgetAmountFor($budgetsByMonth[$monthKey][$item->id_deskripsi] ?? null);
                $actual = (float) ($actualByItemByMonth[$monthKey][$item->id_deskripsi] ?? 0);
                if ($item->kategori === 'CASH_IN') {
                    $monthIncomeBudget += $budget;
                    $monthIncomeActual += $actual;
                } else {
                    $monthExpenseBudget += $budget;
                    $monthExpenseActual += $actual;
                }
            }
            $startDay = Carbon::parse($monthPeriod['start'])->format('j');
            $endDay = Carbon::parse($monthPeriod['end'])->format('j');
            $startDate = FinancialReportPeriod::formatDate($monthPeriod['start']);
            $endDate = FinancialReportPeriod::formatDate($monthPeriod['end']);
            $monthlySummary[] = [
                'label' => $monthPeriod['label'],
                'dates' => $startDay === $endDay ? $startDay : $startDay.'–'.$endDay,
                'datesLong' => $startDate === $endDate ? $startDate : $startDate.' – '.$endDate,
                'income_budget' => round($monthIncomeBudget, 2),
                'income_actual' => round($monthIncomeActual, 2),
                'expense_budget' => round($monthExpenseBudget, 2),
                'expense_actual' => round($monthExpenseActual, 2),
                'profit_loss_budget' => round($monthIncomeBudget - $monthExpenseBudget, 2),
                'profit_loss_actual' => round($monthIncomeActual - $monthExpenseActual, 2),
            ];
        }

        return [
            'rows' => $rows,
            'monthlySummary' => $monthlySummary,
            'totals' => [
                'income_budget' => $incomeTotals['budget'],
                'income_actual' => $incomeTotals['actual'],
                'expense_budget' => $totalExpenseBudget,
                'expense_actual' => $totalExpenseActual,
                'profit_loss_budget' => $profitLossBudget,
                'profit_loss_actual' => $profitLossActual,
            ],
        ];
    }

    private function monthlyIncomeStatementSummary(Collection $accounts, array $months): array
    {
        $dailyAmounts = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereBetween('transaksi.tgl_transaksi', [$months[0]['start'], $months[count($months) - 1]['end']])
            ->select(
                'transaksi.tgl_transaksi',
                'detail_transaksi.id_coa',
                DB::raw('SUM(detail_transaksi.debit) as total_debit'),
                DB::raw('SUM(detail_transaksi.kredit) as total_kredit')
            )
            ->groupBy('transaksi.tgl_transaksi', 'detail_transaksi.id_coa')
            ->get();
        $amountsByMonth = [];
        foreach ($dailyAmounts as $dailyAmount) {
            $monthKey = substr((string) $dailyAmount->tgl_transaksi, 0, 7);
            $accountId = $dailyAmount->id_coa;
            $amountsByMonth[$monthKey][$accountId]['total_debit'] =
                ($amountsByMonth[$monthKey][$accountId]['total_debit'] ?? 0) + (float) $dailyAmount->total_debit;
            $amountsByMonth[$monthKey][$accountId]['total_kredit'] =
                ($amountsByMonth[$monthKey][$accountId]['total_kredit'] ?? 0) + (float) $dailyAmount->total_kredit;
        }

        $summary = [];

        foreach ($months as $monthPeriod) {
            $totals = [
                'revenue' => 0.0,
                'cost_of_sales' => 0.0,
                'operating_expenses' => 0.0,
                'other_income' => 0.0,
                'other_expenses' => 0.0,
                'tax' => 0.0,
            ];
            $leafAccounts = $accounts->reject(fn (ChartOfAccount $account) => $this->hasChildren($account, $accounts));

            foreach ($leafAccounts as $account) {
                $monthKey = $monthPeriod['year'].'-'.str_pad((string) $monthPeriod['month'], 2, '0', STR_PAD_LEFT);
                $amount = $amountsByMonth[$monthKey][$account->id_coa] ?? [];
                $debit = (float) ($amount['total_debit'] ?? 0);
                $credit = (float) ($amount['total_kredit'] ?? 0);
                $prefix = $account->kode_akun[0];

                if ($this->isTaxAccount($account->kode_akun)) {
                    $totals['tax'] += $debit - $credit;
                } elseif ($prefix === '4') {
                    $totals['revenue'] += $credit - $debit;
                } elseif ($prefix === '5') {
                    $totals['cost_of_sales'] += $debit - $credit;
                } elseif ($prefix === '6') {
                    $totals['operating_expenses'] += $debit - $credit;
                } elseif ($prefix === '7') {
                    $totals['other_income'] += $credit - $debit;
                } elseif ($prefix === '8') {
                    $totals['other_expenses'] += $debit - $credit;
                }
            }

            foreach ($totals as $key => $amount) {
                $totals[$key] = round($amount, 2);
            }
            $totals['gross_profit'] = round($totals['revenue'] - $totals['cost_of_sales'], 2);
            $totals['operating_income'] = round($totals['gross_profit'] - $totals['operating_expenses'], 2);
            $totals['net_other'] = round($totals['other_income'] - $totals['other_expenses'], 2);
            $totals['net_income'] = round($totals['operating_income'] + $totals['net_other'] - $totals['tax'], 2);
            $startDay = Carbon::parse($monthPeriod['start'])->format('j');
            $endDay = Carbon::parse($monthPeriod['end'])->format('j');
            $startDate = FinancialReportPeriod::formatDate($monthPeriod['start']);
            $endDate = FinancialReportPeriod::formatDate($monthPeriod['end']);
            $summary[] = [
                'label' => $monthPeriod['label'],
                'dates' => $startDay === $endDay ? $startDay : $startDay.'–'.$endDay,
                'datesLong' => $startDate === $endDate ? $startDate : $startDate.' – '.$endDate,
                'totals' => $totals,
            ];
        }

        return $summary;
    }

    private function lineSubtotal(
        string $label,
        float $budget,
        float $actual,
        string $type = 'subtotal',
        ?float $percentage = null
    ): array
    {
        $row = [
            'label' => $label,
            'type' => $type,
            'depth' => 0,
            'budget' => $budget,
            'actual' => $actual,
            'remaining' => round($budget - $actual, 2),
        ];

        if ($percentage !== null) {
            $row['percentage'] = $percentage;
        }

        return $row;
    }

    private function realizationPercentage(float $actual, float $budget): ?float
    {
        return $budget === 0.0
            ? null
            : round(($actual / $budget) * 100, 2);
    }

    private function accountRows(Collection $accounts, Collection $accountBalances): array
    {
        $accountsByParent = $accounts->groupBy('id_ortu');
        $rows = [];
        $append = function (ChartOfAccount $account, int $depth) use (&$append, &$rows, $accountsByParent, $accountBalances): void {
            $children = $accountsByParent->get($account->id_coa, collect());
            $amount = (float) ($accountBalances->get($account->id_coa) ?? 0);
            $rows[] = [
                'label' => $account->nama_akun,
                'amount' => $amount,
                'type' => $children->isEmpty() ? 'detail' : 'group',
                'depth' => min($depth, 6),
                'account_id' => $account->id_coa,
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

    private function buildAccountBalances(
        Collection $accounts,
        Collection $accountAmounts,
        bool $expense
    ): Collection
    {
        $childrenByParent = $accounts->groupBy('id_ortu');
        $balances = collect();
        $calculate = function (ChartOfAccount $account) use (
            &$calculate,
            $childrenByParent,
            $accountAmounts,
            $expense,
            &$balances
        ): float {
            $children = $childrenByParent->get($account->id_coa, collect());
            if ($children->isNotEmpty()) {
                $balance = $children->sum(fn (ChartOfAccount $child) => $calculate($child));
            } else {
                $amount = $accountAmounts->get($account->id_coa);
                $debit = (float) ($amount->total_debit ?? 0);
                $credit = (float) ($amount->total_kredit ?? 0);
                $balance = $expense ? $debit - $credit : $credit - $debit;
            }

            $balance = round($balance, 2);
            $balances->put($account->id_coa, $balance);

            return $balance;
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

    private function isTaxAccount(string $accountCode): bool
    {
        return $accountCode === self::TAX_ACCOUNT_CODE || str_starts_with($accountCode, self::TAX_ACCOUNT_CODE.'.');
    }
}
