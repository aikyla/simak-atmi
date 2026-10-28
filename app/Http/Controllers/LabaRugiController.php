<?php

namespace App\Http\Controllers;

use App\Exports\LabaRugiExport;
use App\Models\ChartOfAccount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        $filters = $request->validate([
            'bulan' => ['sometimes', 'integer', 'between:1,12'],
            'tahun' => ['sometimes', 'integer', 'between:1900,2100'],
            'tanggal_mulai' => ['sometimes', 'required_with:tanggal_akhir', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['sometimes', 'required_with:tanggal_mulai', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ]);

        $month = (int) ($filters['bulan'] ?? now()->month);
        $year = (int) ($filters['tahun'] ?? now()->year);
        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $startDate = $filters['tanggal_mulai'] ?? $monthStart->toDateString();
        $endDate = $filters['tanggal_akhir'] ?? $monthEnd->toDateString();

        if (
            Carbon::parse($startDate)->format('Y-m') !== $monthStart->format('Y-m')
            || Carbon::parse($endDate)->format('Y-m') !== $monthStart->format('Y-m')
        ) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Rentang tanggal harus berada di bulan dan tahun yang dipilih.',
            ]);
        }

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

        $page = LengthAwarePaginator::resolveCurrentPage();
        $rowsPerPage = 30;
        $paginatedRows = new LengthAwarePaginator(
            collect($rows)->forPage($page, $rowsPerPage)->values(),
            count($rows),
            $rowsPerPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $period = Carbon::parse($startDate)->format('j')
            .'–'.Carbon::parse($endDate)->format('j')
            .' '.self::MONTHS[$month].' '.$year;

        return [
            'month' => $month,
            'year' => $year,
            'months' => self::MONTHS,
            'years' => $years,
            'totals' => $totals,
            'rows' => $paginatedRows,
            'allRows' => $rows,
            'tanggalMulai' => $startDate,
            'tanggalAkhir' => $endDate,
            'period' => $period,
        ];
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
