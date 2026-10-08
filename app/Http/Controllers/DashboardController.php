<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use App\Models\Transaksi;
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

    public function index()
    {
        $today = now();
        $monthStart = $today->copy()->startOfMonth();
        $year = (string) $today->year;
        $month = $today->month;

        $monthTransactions = Transaksi::query()
            ->whereBetween('tgl_transaksi', [$monthStart->toDateString(), $today->toDateString()]);
        $cashFlow = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereColumn('detail_transaksi.id_coa', 'transaksi.id_sumber_coa')
            ->whereBetween('transaksi.tgl_transaksi', [$monthStart->toDateString(), $today->toDateString()])
            ->selectRaw('COALESCE(SUM(detail_transaksi.debit), 0) as income, COALESCE(SUM(detail_transaksi.kredit), 0) as expense')
            ->first();

        $budgets = Budget::query()
            ->with('deskripsi:id_deskripsi,kategori')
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

        $weekPlan = [0.0, 0.0, 0.0, 0.0];
        foreach ($expenseBudgets as $budget) {
            for ($week = 1; $week <= 4; $week++) {
                $weekPlan[$week - 1] += (float) $budget->{"minggu_{$week}"};
            }
        }

        $weekActual = [0.0, 0.0, 0.0, 0.0];
        $expenseTransactions = (clone $monthTransactions)
            ->whereNotNull('id_deskripsi')
            ->whereHas('budgetItem', fn ($query) => $query->where('kategori', 'CASH_OUT'))
            ->with(['budgetItem:id_deskripsi,kategori', 'details:id_detail,id_transaksi,id_coa,debit,kredit'])
            ->get();
        foreach ($expenseTransactions as $transaction) {
            $sourceDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa
            );
            $day = (int) $transaction->tgl_transaksi->day;
            $weekIndex = $day <= 9 ? 0 : ($day <= 16 ? 1 : ($day <= 23 ? 2 : 3));
            $weekActual[$weekIndex] += (float) ($sourceDetail?->kredit ?? 0);
        }

        $income = (float) $cashFlow->income;
        $expense = (float) $cashFlow->expense;
        $budgetRealizedExpense = array_sum($weekActual);

        return view('dashboard', [
            'monthName' => self::MONTHS[$month],
            'income' => $income,
            'incomeBudget' => $incomeBudget,
            'incomeRemaining' => $incomeBudget - $income,
            'expense' => $expense,
            'expenseBudget' => $expenseBudget,
            'expenseRemaining' => $expenseBudget - $expense,
            'cashBalance' => $cashBalance,
            'bankBalance' => $bankBalance,
            'totalBalance' => $totalBalance,
            'budgetAbsorption' => $expenseBudget > 0 ? round(($budgetRealizedExpense / $expenseBudget) * 100) : 0,
            'budgetRealizedExpense' => $budgetRealizedExpense,
            'latestTransactions' => $latestTransactions,
            'monthlyTransactionCount' => $transactionCount,
            'incomeCompact' => $this->formatCompactRupiah($income),
            'expenseCompact' => $this->formatCompactRupiah($expense),
            'totalBalanceCompact' => $this->formatCompactRupiah($totalBalance),
            'chartLabels' => ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
            'chartPlan' => $weekPlan,
            'chartActual' => $weekActual,
        ]);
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
