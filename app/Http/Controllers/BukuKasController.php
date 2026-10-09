<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Transaksi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BukuKasController extends Controller
{
    private const MONTH_NAMES = [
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
        $data = $this->ledgerData($request);
        $data['transactions'] = $this->paginateLedgerRows(
            $data['query'],
            $data['accountIds'],
            $data['openingBalance'],
            $data['search'] !== '',
            $data['ledgerCoaId'],
            $data['normalBalance'],
            $data['startDate']
        );

        return view('buku-kas.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->ledgerData($request);
        $data['transactions'] = $this->ledgerRows(
            $data['query']->get(),
            $data['accountIds'],
            $data['openingBalance'],
            $data['search'] !== '',
            $data['ledgerCoaId'],
            $data['normalBalance']
        );

        return view('buku-kas.print', $data);
    }

    public function export(Request $request)
    {
        $data = $this->ledgerData($request);
        $transactions = $this->ledgerRows(
            $data['query']->get(),
            $data['accountIds'],
            $data['openingBalance'],
            $data['search'] !== '',
            $data['ledgerCoaId'],
            $data['normalBalance']
        );

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku Kas Bank');
        $sheet->fromArray([
            ['Buku', $data['account']->nama_akun],
            ['Periode', $data['periodLabel']],
            ['Saldo awal', null],
            ['Total uang masuk', null],
            ['Total uang keluar', null],
            ['Saldo saat ini', null],
            [],
            ['No. Ref', 'Tanggal', 'Kode COA', 'Deskripsi Transaksi', 'Debit', 'Kredit', 'Saldo'],
        ], null, 'A1');
        $sheet->setCellValue('B3', $data['openingBalance']);
        $sheet->setCellValue('B4', $data['totalIncome']);
        $sheet->setCellValue('B5', $data['totalExpense']);
        $sheet->setCellValue('B6', $data['currentBalance']);

        $rowNumber = 9;
        foreach ($transactions as $transaction) {
            $sheet->fromArray([[
                $transaction->reference,
                $transaction->date,
                $transaction->counterpartCode,
                $transaction->description,
                $transaction->debit,
                $transaction->credit,
                $transaction->balance,
            ]], null, 'A'.$rowNumber++);
        }
        $lastDataRow = max(8, $rowNumber - 1);
        $sheet->getStyle('A1:A6')->getFont()->setBold(true);
        $sheet->getStyle('A8:G8')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '074768']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getStyle('A8:G'.$lastDataRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A1:B6')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);
        if ($transactions->isNotEmpty()) {
            $table = new Table('A8:G'.$lastDataRow, 'BukuKasBank');
            $table->getStyle()
                ->setTheme('TableStyleMedium2')
                ->setShowRowStripes(true);
            $sheet->addTable($table);
        }
        foreach (range('E', 'G') as $column) {
            $sheet->getStyle($column.'9:'.$column.$lastDataRow)
                ->getNumberFormat()
                ->setFormatCode('"Rp" #,##0.00;[Red]-"Rp" #,##0.00');
        }
        $sheet->getStyle('B3:B6')->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]-"Rp" #,##0.00');
        $sheet->freezePane('A9');
        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = sprintf(
            'buku-%s-%s-%02d.xlsx',
            $data['accountKey'] === 'cash' ? 'kas' : 'bank',
            $data['year'],
            $data['month']
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function ledgerData(Request $request): array
    {
        $cashAccounts = ChartOfAccount::query()
            ->cashSources()
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun']);
        $bankAccounts = ChartOfAccount::query()
            ->bankSources()
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun']);

        $ledgerFilters = $request->validate([
            'coa_id' => ['sometimes', 'integer', 'exists:coa,id_coa'],
            'start_date' => ['sometimes', 'required_with:end_date', 'date_format:Y-m-d'],
            'end_date' => ['sometimes', 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $ledgerCoaId = isset($ledgerFilters['coa_id']) ? (int) $ledgerFilters['coa_id'] : null;
        $validAccountKeys = array_merge(['cash'], $bankAccounts->pluck('id_coa')->map(fn ($id) => (string) $id)->all());
        $accountKey = (string) ($request->validate([
            'account' => ['sometimes', 'string', Rule::in($validAccountKeys)],
        ])['account'] ?? 'cash');
        if ($ledgerCoaId !== null) {
            $accountKey = 'coa-'.$ledgerCoaId;
        }

        $account = $ledgerCoaId !== null
            ? ChartOfAccount::query()->findOrFail($ledgerCoaId)
            : ($accountKey === 'cash'
            ? (object) ['id_coa' => null, 'kode_akun' => '', 'nama_akun' => 'Buku Kas']
            : $bankAccounts->firstWhere('id_coa', (int) $accountKey));
        $accountIds = $ledgerCoaId !== null
            ? [$ledgerCoaId]
            : ($accountKey === 'cash'
            ? $cashAccounts->pluck('id_coa')->all()
            : [(int) $accountKey]);

        $period = $request->validate([
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:2000,2100'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $month = (int) ($period['month'] ?? now()->month);
        $year = (int) ($period['year'] ?? now()->year);
        $search = trim((string) ($period['q'] ?? ''));
        $monthStart = sprintf('%04d-%02d-01', $year, $month);
        $startDate = $ledgerFilters['start_date'] ?? $monthStart;
        $endDate = $ledgerFilters['end_date'] ?? date('Y-m-t', strtotime($monthStart));
        $month = (int) substr($startDate, 5, 2);
        $year = (int) substr($startDate, 0, 4);
        $generalLedger = $ledgerCoaId !== null;
        $normalBalance = $generalLedger ? $account->accounting_normal_balance : 'DEBIT';
        $periodLabel = $startDate === sprintf('%04d-%02d-01', $year, $month)
            && $endDate === date('Y-m-t', strtotime($startDate))
            ? self::MONTH_NAMES[$month].' '.$year
            : date('d/m/Y', strtotime($startDate)).' – '.date('d/m/Y', strtotime($endDate));

        $openingDate = date('Y-m-d', strtotime($startDate.' -1 day'));
        $openingMovement = $this->movement($accountIds, null, $openingDate, $ledgerCoaId);
        $openingBalance = $normalBalance === 'CREDIT'
            ? $openingMovement['credit'] - $openingMovement['debit']
            : $openingMovement['debit'] - $openingMovement['credit'];
        $periodMovement = $this->movement($accountIds, $startDate, $endDate, $ledgerCoaId);
        $totalIncome = $periodMovement['debit'];
        $totalExpense = $periodMovement['credit'];
        $currentBalance = $openingBalance + ($normalBalance === 'CREDIT'
            ? $totalExpense - $totalIncome
            : $totalIncome - $totalExpense);

        $query = Transaksi::query()
            ->with(['details.coa'])
            ->when($generalLedger, fn (Builder $builder) => $builder->whereHas(
                'details',
                fn (Builder $details) => $details->where('id_coa', $ledgerCoaId)
            ), fn (Builder $builder) => $builder->whereIn('id_sumber_coa', $accountIds))
            ->whereBetween('tgl_transaksi', [$startDate, $endDate])
            ->orderBy('tgl_transaksi')
            ->orderBy('id_transaksi');

        if ($search !== '') {
            $referenceId = preg_match('/^(?:TRX-)?0*(\d+)$/i', $search, $matches)
                ? (int) $matches[1]
                : null;
            $query->where(function (Builder $builder) use ($search, $referenceId) {
                $builder->where('deskripsi', 'like', '%'.$search.'%');
                if ($referenceId !== null) {
                    $builder->orWhere('id_transaksi', $referenceId);
                }
            });
        }

        $yearsQuery = Transaksi::query();
        if ($generalLedger) {
            $yearsQuery->whereHas('details', fn (Builder $builder) => $builder->where('id_coa', $ledgerCoaId));
        } else {
            $yearsQuery->whereIn('id_sumber_coa', array_merge($cashAccounts->pluck('id_coa')->all(), $bankAccounts->pluck('id_coa')->all()));
        }
        $years = $yearsQuery
            ->selectRaw('MIN(tgl_transaksi) as earliest_date')
            ->value('earliest_date');
        $firstYear = $years ? (int) substr((string) $years, 0, 4) : $year;

        return [
            'cashAccounts' => $cashAccounts,
            'bankAccounts' => $bankAccounts,
            'account' => $account,
            'accountKey' => $accountKey,
            'accountIds' => $accountIds,
            'ledgerCoaId' => $ledgerCoaId,
            'normalBalance' => $normalBalance,
            'generalLedger' => $generalLedger,
            'month' => $month,
            'monthNames' => self::MONTH_NAMES,
            'year' => $year,
            'years' => range(min($firstYear, $year), max(now()->year, $year)),
            'periodLabel' => $periodLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'search' => $search,
            'openingBalance' => $openingBalance,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'currentBalance' => $currentBalance,
            'query' => $query,
        ];
    }

    private function movement(
        array $accountIds,
        ?string $startDate,
        ?string $endDate,
        ?int $ledgerCoaId = null
    ): array
    {
        if ($accountIds === []) {
            return ['debit' => 0.0, 'credit' => 0.0];
        }

        $query = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi');
        if ($ledgerCoaId !== null) {
            $query->where('detail_transaksi.id_coa', $ledgerCoaId);
        } else {
            $query->whereIn('transaksi.id_sumber_coa', $accountIds)
                ->whereIn('detail_transaksi.id_coa', $accountIds);
        }
        if ($startDate !== null) {
            $query->whereDate('transaksi.tgl_transaksi', '>=', $startDate);
        }
        if ($endDate !== null) {
            $query->whereDate('transaksi.tgl_transaksi', '<=', $endDate);
        }

        $totals = $query->selectRaw('COALESCE(SUM(detail_transaksi.debit), 0) as debit')
            ->selectRaw('COALESCE(SUM(detail_transaksi.kredit), 0) as credit')
            ->first();

        return ['debit' => (float) $totals->debit, 'credit' => (float) $totals->credit];
    }

    private function paginateLedgerRows(
        Builder $query,
        array $accountIds,
        float $openingBalance,
        bool $searched,
        ?int $ledgerCoaId = null,
        string $normalBalance = 'DEBIT',
        ?string $periodStart = null
    ): LengthAwarePaginator {
        $transactions = $query->paginate(20)->withQueryString();
        $items = $transactions->getCollection();
        if ($items->isEmpty()) {
            return $transactions->setCollection(collect());
        }

        $first = $items->first();
        $balance = $openingBalance + $this->movementBefore(
            $accountIds,
            $periodStart ?? $first->tgl_transaksi->copy()->startOfMonth()->format('Y-m-d'),
            $first->tgl_transaksi->format('Y-m-d'),
            $first->id_transaksi,
            $ledgerCoaId,
            $normalBalance
        );

        return $transactions->setCollection($this->ledgerRows(
            $items,
            $accountIds,
            $balance,
            $searched,
            $ledgerCoaId,
            $normalBalance
        ));
    }

    private function movementBefore(
        array $accountIds,
        string $periodStart,
        string $date,
        int $transactionId,
        ?int $ledgerCoaId = null,
        string $normalBalance = 'DEBIT'
    ): float {
        if ($accountIds === []) {
            return 0.0;
        }

        $query = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi');
        if ($ledgerCoaId !== null) {
            $query->where('detail_transaksi.id_coa', $ledgerCoaId);
        } else {
            $query->whereIn('transaksi.id_sumber_coa', $accountIds)
                ->whereIn('detail_transaksi.id_coa', $accountIds);
        }

        $movementColumn = $normalBalance === 'CREDIT'
            ? 'detail_transaksi.kredit - detail_transaksi.debit'
            : 'detail_transaksi.debit - detail_transaksi.kredit';

        return (float) $query
            ->whereDate('transaksi.tgl_transaksi', '>=', $periodStart)
            ->where(function ($query) use ($date, $transactionId) {
                $query->whereDate('transaksi.tgl_transaksi', '<', $date)
                    ->orWhere(function ($query) use ($date, $transactionId) {
                        $query->whereDate('transaksi.tgl_transaksi', '=', $date)
                            ->where('transaksi.id_transaksi', '<', $transactionId);
                    });
            })
            ->selectRaw('COALESCE(SUM('.$movementColumn.'), 0) as movement')
            ->value('movement');
    }

    private function movementBetween(
        array $accountIds,
        string $previousDate,
        int $previousId,
        string $currentDate,
        int $currentId,
        ?int $ledgerCoaId = null,
        string $normalBalance = 'DEBIT'
    ): float {
        $query = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi');
        if ($ledgerCoaId !== null) {
            $query->where('detail_transaksi.id_coa', $ledgerCoaId);
        } else {
            $query->whereIn('transaksi.id_sumber_coa', $accountIds)
                ->whereIn('detail_transaksi.id_coa', $accountIds);
        }
        $movementColumn = $normalBalance === 'CREDIT'
            ? 'detail_transaksi.kredit - detail_transaksi.debit'
            : 'detail_transaksi.debit - detail_transaksi.kredit';

        return (float) $query
            ->where(function ($query) use ($previousDate, $previousId) {
                $query->whereDate('transaksi.tgl_transaksi', '>', $previousDate)
                    ->orWhere(function ($query) use ($previousDate, $previousId) {
                        $query->whereDate('transaksi.tgl_transaksi', '=', $previousDate)
                            ->where('transaksi.id_transaksi', '>', $previousId);
                    });
            })
            ->where(function ($query) use ($currentDate, $currentId) {
                $query->whereDate('transaksi.tgl_transaksi', '<', $currentDate)
                    ->orWhere(function ($query) use ($currentDate, $currentId) {
                        $query->whereDate('transaksi.tgl_transaksi', '=', $currentDate)
                            ->where('transaksi.id_transaksi', '<=', $currentId);
                    });
            })
            ->selectRaw('COALESCE(SUM('.$movementColumn.'), 0) as movement')
            ->value('movement');
    }

    private function ledgerRows(
        Collection $transactions,
        array $accountIds,
        float $balance,
        bool $searched = false,
        ?int $ledgerCoaId = null,
        string $normalBalance = 'DEBIT'
    ): Collection {
        $previousDate = null;
        $previousId = null;

        return $transactions->map(function (Transaksi $transaction) use (
            $accountIds,
            &$balance,
            &$previousDate,
            &$previousId,
            $searched,
            $ledgerCoaId,
            $normalBalance
        ) {
            $targetIds = $ledgerCoaId === null ? $accountIds : [$ledgerCoaId];
            $targetDetails = $transaction->details->filter(
                fn ($detail) => in_array((int) $detail->id_coa, $targetIds, true)
            );
            $debit = (float) $targetDetails->sum('debit');
            $credit = (float) $targetDetails->sum('kredit');
            $transactionDate = $transaction->tgl_transaksi->format('Y-m-d');
            if ($searched && $previousDate !== null && $previousId !== null) {
                $balance += $this->movementBetween(
                    $accountIds,
                    $previousDate,
                    $previousId,
                    $transactionDate,
                    $transaction->id_transaksi,
                    $ledgerCoaId,
                    $normalBalance
                );
            } else {
                $balance += $normalBalance === 'CREDIT' ? $credit - $debit : $debit - $credit;
            }
            $previousDate = $transactionDate;
            $previousId = $transaction->id_transaksi;
            $counterpart = $transaction->details->first(
                fn ($detail) => ! in_array((int) $detail->id_coa, $targetIds, true)
            )?->coa;

            return (object) [
                'reference' => 'TRX-'.str_pad((string) $transaction->id_transaksi, 6, '0', STR_PAD_LEFT),
                'date' => $transaction->tgl_transaksi->format('d/m/Y'),
                'counterpartCode' => $counterpart?->kode_akun ?? '-',
                'description' => $transaction->deskripsi,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $balance,
            ];
        });
    }
}
