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

    public function exportExcel(Request $request): Response
    {
        $report = $this->report($request);
        $period = $report['period'];
        $xml = $this->spreadsheetXml($report, $period);

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laba-rugi-'.$report['year'].'-'.str_pad((string) $report['month'], 2, '0', STR_PAD_LEFT).'.xls"',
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

            foreach ($sectionAccounts as $account) {
                $totals[$key] += $this->accountAmount($account, $accountAmounts, $group['expense']);
            }
            $totals[$key] = round($totals[$key], 2);

            $rows[] = ['label' => $group['title'], 'amount' => null, 'type' => 'section', 'depth' => 0];
            $rows = array_merge($rows, $this->accountRows($sectionAccounts, $accountAmounts, $group['expense']));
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
        foreach ($taxAccounts as $account) {
            $totals['tax'] += $this->accountAmount($account, $accountAmounts, true);
        }
        $totals['tax'] = round($totals['tax'], 2);

        $totals['net_other'] = round($totals['other_income'] - $totals['other_expenses'], 2);
        $totals['income_before_tax'] = round($totals['operating_income'] + $totals['net_other'], 2);
        $totals['net_income'] = round($totals['income_before_tax'] - $totals['tax'], 2);

        $rows[] = ['label' => 'TOTAL PENDAPATAN & BEBAN NON OPERASIONAL (NET)', 'amount' => $totals['net_other'], 'type' => 'total', 'depth' => 0];
        $rows[] = ['label' => 'LABA / RUGI BERSIH SEBELUM PAJAK (EBT)', 'amount' => $totals['income_before_tax'], 'type' => 'total', 'depth' => 0];
        $rows[] = ['label' => 'Pajak Penghasilan (PPh Final)', 'amount' => $totals['tax'], 'type' => 'detail', 'depth' => 1];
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

    private function accountRows(Collection $accounts, Collection $accountAmounts, bool $expense): array
    {
        $accountsByParent = $accounts->groupBy('id_ortu');
        $rows = [];
        $append = function (ChartOfAccount $account, int $depth) use (&$append, &$rows, $accountsByParent, $accountAmounts, $expense): void {
            $children = $accountsByParent->get($account->id_coa, collect());
            $amount = $this->accountAmount($account, $accountAmounts, $expense);
            $rows[] = [
                'label' => $account->nama_akun,
                'amount' => $children->isEmpty() || $amount !== 0.0 ? $amount : null,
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

    private function accountAmount(ChartOfAccount $account, Collection $accountAmounts, bool $expense): float
    {
        $amount = $accountAmounts->get($account->id_coa);
        $debit = (float) ($amount->total_debit ?? 0);
        $credit = (float) ($amount->total_kredit ?? 0);

        return round($expense ? $debit - $credit : $credit - $debit, 2);
    }

    private function isTaxAccount(string $accountCode): bool
    {
        return $accountCode === self::TAX_ACCOUNT_CODE || str_starts_with($accountCode, self::TAX_ACCOUNT_CODE.'.');
    }

    private function spreadsheetXml(array $report, string $period): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.
            '<?mso-application progid="Excel.Sheet"?>'.
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '.
            'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'.
            '<Styles>'.
            '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="16"/><Alignment ss:Horizontal="Center"/></Style>'.
            '<Style ss:ID="Period"><Font ss:Italic="1" ss:Color="#4B5563"/><Alignment ss:Horizontal="Center"/></Style>'.
            '<Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#FDE68A" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'.
            '<Style ss:ID="Section"><Font ss:Bold="1"/><Interior ss:Color="#D1D5DB" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'.
            '<Style ss:ID="Group"><Font ss:Bold="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'.
            '<Style ss:ID="Total"><Font ss:Bold="1"/><Interior ss:Color="#D1D5DB" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'.
            '<Style ss:ID="Final"><Font ss:Bold="1"/><Interior ss:Color="#D1D5DB" ss:Pattern="Solid"/><NumberFormat ss:Format="&quot;Rp&quot; #,##0.00;[Red]-&quot;Rp&quot; #,##0.00"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'.
            '<Style ss:ID="Text"><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'.
            '<Style ss:ID="Amount"><NumberFormat ss:Format="&quot;Rp&quot; #,##0.00;[Red]-&quot;Rp&quot; #,##0.00"/><Alignment ss:Horizontal="Right"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>'.
            '</Styles><Worksheet ss:Name="Laba Rugi"><Table><Column ss:Width="460"/><Column ss:Width="160"/>';
        $xml .= '<Row><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">Laporan Laba Rugi</Data></Cell></Row>';
        $xml .= '<Row><Cell ss:MergeAcross="1" ss:StyleID="Period"><Data ss:Type="String">Periode: '.$this->xmlEscape($period).'</Data></Cell></Row>';
        $xml .= '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">Chart of Accounts</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Nominal</Data></Cell></Row>';

        foreach ($report['allRows'] as $row) {
            $style = match ($row['type']) {
                'section' => 'Section',
                'group' => 'Group',
                'subtotal', 'total' => 'Total',
                'final' => 'Final',
                default => 'Text',
            };
            $label = str_repeat('    ', $row['depth']).$row['label'];
            $styleAttribute = ' ss:StyleID="'.$style.'"';
            $xml .= '<Row><Cell'.$styleAttribute.'><Data ss:Type="String">'.$this->xmlEscape($label).'</Data></Cell>';
            $xml .= $row['amount'] === null
                ? '<Cell ss:StyleID="'.$style.'"/>'
                : $this->xmlAmount((float) $row['amount'], $style === 'Final');
            $xml .= '</Row>';
        }

        return $xml.'</Table></Worksheet></Workbook>';
    }

    private function xmlAmount(float $amount, bool $final = false): string
    {
        $style = $final ? ' ss:StyleID="Final"' : ' ss:StyleID="Amount"';

        return '<Cell'.$style.'><Data ss:Type="Number">'.number_format($amount, 2, '.', '').'</Data></Cell>';
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
