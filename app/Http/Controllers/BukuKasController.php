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
            $data['search'] !== ''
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
            $data['search'] !== ''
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
            $data['search'] !== ''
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

        $validAccountKeys = array_merge(['cash'], $bankAccounts->pluck('id_coa')->map(fn ($id) => (string) $id)->all());
        $accountKey = (string) ($request->validate([
            'account' => ['sometimes', 'string', Rule::in($validAccountKeys)],
        ])['account'] ?? 'cash');

        $account = $accountKey === 'cash'
            ? (object) ['id_coa' => null, 'kode_akun' => '', 'nama_akun' => 'Buku Kas']
            : $bankAccounts->firstWhere('id_coa', (int) $accountKey);
        $accountIds = $accountKey === 'cash'
            ? $cashAccounts->pluck('id_coa')->all()
            : [(int) $accountKey];

        $period = $request->validate([
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:2000,2100'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $month = (int) ($period['month'] ?? now()->month);
        $year = (int) ($period['year'] ?? now()->year);
        $search = trim((string) ($period['q'] ?? ''));
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        $periodLabel = self::MONTH_NAMES[$month].' '.$year;

        $openingDate = date('Y-m-d', strtotime($startDate.' -1 day'));
        $openingMovement = $this->movement($accountIds, null, $openingDate);
        $openingBalance = $openingMovement['debit'] - $openingMovement['credit'];
        $periodMovement = $this->movement($accountIds, $startDate, $endDate);
        $totalIncome = $periodMovement['debit'];
        $totalExpense = $periodMovement['credit'];
        $currentBalance = $openingBalance + $totalIncome - $totalExpense;

        $query = Transaksi::query()
            ->with(['details.coa'])
            ->whereIn('id_sumber_coa', $accountIds)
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

        $years = Transaksi::query()
            ->whereIn('id_sumber_coa', array_merge($cashAccounts->pluck('id_coa')->all(), $bankAccounts->pluck('id_coa')->all()))
            ->selectRaw('MIN(tgl_transaksi) as earliest_date')
            ->value('earliest_date');
        $firstYear = $years ? (int) substr((string) $years, 0, 4) : $year;

        return [
            'cashAccounts' => $cashAccounts,
            'bankAccounts' => $bankAccounts,
            'account' => $account,
            'accountKey' => $accountKey,
            'accountIds' => $accountIds,
            'month' => $month,
            'monthNames' => self::MONTH_NAMES,
            'year' => $year,
            'years' => range(min($firstYear, $year), max(now()->year, $year)),
            'periodLabel' => $periodLabel,
            'search' => $search,
            'openingBalance' => $openingBalance,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'currentBalance' => $currentBalance,
            'query' => $query,
        ];
    }

    private function movement(array $accountIds, ?string $startDate, ?string $endDate): array
    {
        if ($accountIds === []) {
            return ['debit' => 0.0, 'credit' => 0.0];
        }

        $query = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereIn('transaksi.id_sumber_coa', $accountIds)
            ->whereIn('detail_transaksi.id_coa', $accountIds);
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
        bool $searched
    ): LengthAwarePaginator {
        $transactions = $query->paginate(20)->withQueryString();
        $items = $transactions->getCollection();
        if ($items->isEmpty()) {
            return $transactions->setCollection(collect());
        }

        $first = $items->first();
        $balance = $openingBalance + $this->movementBefore(
            $accountIds,
            $first->tgl_transaksi->copy()->startOfMonth()->format('Y-m-d'),
            $first->tgl_transaksi->format('Y-m-d'),
            $first->id_transaksi
        );

        return $transactions->setCollection($this->ledgerRows($items, $accountIds, $balance, $searched));
    }

    private function movementBefore(
        array $accountIds,
        string $periodStart,
        string $date,
        int $transactionId
    ): float {
        if ($accountIds === []) {
            return 0.0;
        }

        return (float) DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereIn('transaksi.id_sumber_coa', $accountIds)
            ->whereIn('detail_transaksi.id_coa', $accountIds)
            ->whereDate('transaksi.tgl_transaksi', '>=', $periodStart)
            ->where(function ($query) use ($date, $transactionId) {
                $query->whereDate('transaksi.tgl_transaksi', '<', $date)
                    ->orWhere(function ($query) use ($date, $transactionId) {
                        $query->whereDate('transaksi.tgl_transaksi', '=', $date)
                            ->where('transaksi.id_transaksi', '<', $transactionId);
                    });
            })
            ->selectRaw('COALESCE(SUM(detail_transaksi.debit - detail_transaksi.kredit), 0) as movement')
            ->value('movement');
    }

    private function movementBetween(
        array $accountIds,
        string $previousDate,
        int $previousId,
        string $currentDate,
        int $currentId
    ): float {
        return (float) DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->whereIn('transaksi.id_sumber_coa', $accountIds)
            ->whereIn('detail_transaksi.id_coa', $accountIds)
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
            ->selectRaw('COALESCE(SUM(detail_transaksi.debit - detail_transaksi.kredit), 0) as movement')
            ->value('movement');
    }

    private function ledgerRows(
        Collection $transactions,
        array $accountIds,
        float $balance,
        bool $searched = false
    ): Collection {
        $previousDate = null;
        $previousId = null;

        return $transactions->map(function (Transaksi $transaction) use (
            $accountIds,
            &$balance,
            &$previousDate,
            &$previousId,
            $searched
        ) {
            $sourceDetail = $transaction->details->first(
                fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa
            );
            $debit = (float) ($sourceDetail?->debit ?? 0);
            $credit = (float) ($sourceDetail?->kredit ?? 0);
            $transactionDate = $transaction->tgl_transaksi->format('Y-m-d');
            if ($searched && $previousDate !== null && $previousId !== null) {
                $balance += $this->movementBetween(
                    $accountIds,
                    $previousDate,
                    $previousId,
                    $transactionDate,
                    $transaction->id_transaksi
                );
            } else {
                $balance += $debit - $credit;
            }
            $previousDate = $transactionDate;
            $previousId = $transaction->id_transaksi;
            $counterpart = $transaction->details->first(
                fn ($detail) => ! in_array((int) $detail->id_coa, $accountIds, true)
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
