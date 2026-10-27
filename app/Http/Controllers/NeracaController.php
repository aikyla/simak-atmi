<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

        return response($this->spreadsheetXml($report), 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="neraca-'.$report['year'].'-'.str_pad((string) $report['month'], 2, '0', STR_PAD_LEFT).'.xls"',
        ]);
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

        $totals = [
            'assets' => $this->totalBalance($assetAccounts, $accountBalances),
            'liabilities' => $this->totalBalance($liabilityAccounts, $accountBalances),
            'posted_equities' => $this->totalBalance($equityAccounts, $accountBalances),
            'current_earnings' => $this->currentYearEarnings($accounts, $year, $endDate),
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

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $rowsPerPage = 30;
        $paginatedRows = new LengthAwarePaginator(
            collect($rows)->forPage($currentPage, $rowsPerPage)->values(),
            count($rows),
            $rowsPerPage,
            $currentPage,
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

    private function currentYearEarnings(Collection $accounts, int $year, string $endDate): float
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

        $earnings = 0.0;
        foreach ($accounts as $account) {
            if ($this->hasChildren($account, $accounts)) {
                continue;
            }
            $prefix = $account->kode_akun[0];
            $amount = $periodBalances->get($account->id_coa);
            $debit = (float) ($amount->total_debit ?? 0);
            $credit = (float) ($amount->total_kredit ?? 0);

            if (in_array($prefix, ['4', '7'], true)) {
                $earnings += (float) $account->opening_balance + $credit - $debit;
            } elseif (in_array($prefix, ['5', '6', '8'], true)) {
                $earnings -= (float) $account->opening_balance + $debit - $credit;
            }
        }

        return round($earnings, 2);
    }

    private function spreadsheetXml(array $report): string
    {
        $borders = '<Borders>'.
            '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'.
            '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'.
            '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>'.
            '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>'.
            '</Borders>';
        $cellStyle = fn (string $id, string $font = '', string $fill = '', string $alignment = '', string $numberFormat = '') => '<Style ss:ID="'.$id.'">'.$font.$fill.$alignment.$numberFormat.$borders.'</Style>';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.
            '<?mso-application progid="Excel.Sheet"?>'.
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '.
            'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'.
            '<Styles>'.
            '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="16"/><Alignment ss:Horizontal="Center"/></Style>'.
            '<Style ss:ID="Period"><Font ss:Italic="1" ss:Color="#4B5563"/><Alignment ss:Horizontal="Center"/></Style>'.
            $cellStyle('Header', '<Font ss:Bold="1"/>', '<Interior ss:Color="#FBAA19" ss:Pattern="Solid"/>', '<Alignment ss:Horizontal="Center"/>').
            $cellStyle('SummaryLabel', '<Font ss:Bold="1"/>').
            $cellStyle('SummaryAmount', '', '', '<Alignment ss:Horizontal="Right"/>', '<NumberFormat ss:Format="&quot;Rp&quot; #,##0.00;[Red](&quot;Rp&quot; #,##0.00)"/>').
            $cellStyle('Section', '<Font ss:Bold="1"/>', '<Interior ss:Color="#D1D5DB" ss:Pattern="Solid"/>').
            $cellStyle('Group', '<Font ss:Bold="1"/>', '<Interior ss:Color="#F3F4F6" ss:Pattern="Solid"/>').
            $cellStyle('Total', '<Font ss:Bold="1"/>', '<Interior ss:Color="#E5E7EB" ss:Pattern="Solid"/>', '', '<NumberFormat ss:Format="&quot;Rp&quot; #,##0.00;[Red](&quot;Rp&quot; #,##0.00)"/>').
            $cellStyle('Final', '<Font ss:Bold="1"/>', '<Interior ss:Color="#FBAA19" ss:Pattern="Solid"/>', '', '<NumberFormat ss:Format="&quot;Rp&quot; #,##0.00;[Red](&quot;Rp&quot; #,##0.00)"/>').
            $cellStyle('Amount', '', '', '<Alignment ss:Horizontal="Right"/>', '<NumberFormat ss:Format="&quot;Rp&quot; #,##0.00;[Red](&quot;Rp&quot; #,##0.00)"/>');
        for ($depth = 0; $depth <= 6; $depth++) {
            $xml .= $cellStyle('Label'.$depth, '', '', '<Alignment ss:Indent="'.$depth.'"/>');
        }
        $xml .= '</Styles><Worksheet ss:Name="Neraca"><Table><Column ss:Width="520"/><Column ss:AutoFitWidth="1" ss:Width="190"/>';
        $xml .= '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">Laporan Neraca</Data></Cell></Row>';
        $xml .= '<Row><Cell ss:MergeAcross="1" ss:StyleID="Period"><Data ss:Type="String">Periode laporan: '.$this->xmlEscape($report['period']).' (saldo s.d. '.$this->xmlEscape(Carbon::parse($report['tanggalAkhir'])->format('d/m/Y')).')</Data></Cell></Row>';
        $xml .= '<Row><Cell ss:StyleID="SummaryLabel"><Data ss:Type="String">Total Aset</Data></Cell>'.$this->xmlAmount($report['totals']['assets'], 'SummaryAmount').'</Row>';
        $xml .= '<Row><Cell ss:StyleID="SummaryLabel"><Data ss:Type="String">Total Liabilities</Data></Cell>'.$this->xmlAmount($report['totals']['liabilities'], 'SummaryAmount').'</Row>';
        $xml .= '<Row><Cell ss:StyleID="SummaryLabel"><Data ss:Type="String">Total Equities</Data></Cell>'.$this->xmlAmount($report['totals']['equities'], 'SummaryAmount').'</Row>';
        $balanceStatus = $report['totals']['is_balanced']
            ? 'BALANCED'
            : 'NOT BALANCED (Rp'.number_format(abs($report['totals']['balance_difference']), 0, ',', '.').')';
        $xml .= '<Row><Cell ss:StyleID="SummaryLabel"><Data ss:Type="String">Balance Check</Data></Cell><Cell ss:StyleID="SummaryAmount"><Data ss:Type="String">'.$balanceStatus.'</Data></Cell></Row>';
        $xml .= '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">Chart of Accounts</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Saldo</Data></Cell></Row>';

        foreach ($report['allRows'] as $row) {
            $style = match ($row['type']) {
                'section' => 'Section',
                'group' => 'Group',
                'total' => 'Total',
                'final' => 'Final',
                default => 'Label'.min($row['depth'], 6),
            };
            $amountStyle = match ($row['type']) {
                'section' => 'Section',
                'group' => 'Group',
                'total' => 'Total',
                'final' => 'Final',
                default => 'Amount',
            };
            $xml .= '<Row><Cell ss:StyleID="'.$style.'"><Data ss:Type="String">'.$this->xmlEscape($row['label']).'</Data></Cell>';
            $xml .= $row['amount'] === null
                ? '<Cell ss:StyleID="'.$amountStyle.'"/>'
                : $this->xmlAmount((float) $row['amount'], $amountStyle);
            $xml .= '</Row>';
        }

        return $xml.'</Table></Worksheet></Workbook>';
    }

    private function xmlAmount(float $amount, string $style = 'Amount'): string
    {
        return '<Cell ss:StyleID="'.$style.'"><Data ss:Type="Number">'.number_format($amount, 2, '.', '').'</Data></Cell>';
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
