<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use App\Models\PeriodLock;
use App\Models\Transaksi;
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
        $data['coaOptions'] = ChartOfAccount::query()
            ->whereDoesntHave('children')
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun']);
        $data['budgetItems'] = MasterDeskripsi::query()
            ->orderBy('urutan')
            ->orderBy('nama_deskripsi')
            ->get(['id_deskripsi', 'id_coa', 'nama_deskripsi', 'kategori', 'lini_usaha']);
        $printQuery = clone $data['query'];
        $data['transactions'] = $this->ledgerCollection(
            $data['query'],
            $data['accountIds'],
            $data['openingBalance'],
            $data['ledgerCoaId'],
            $data['normalBalance'],
            $data['startDate']
        );
        $data['printTransactions'] = $this->ledgerRows(
            $printQuery->get(),
            $data['accountIds'],
            $data['openingBalance'],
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
            $data['ledgerCoaId'],
            $data['normalBalance'],
            $data['startDate']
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
            $data['ledgerCoaId'],
            $data['normalBalance'],
            $data['startDate']
        );

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku Kas Bank');
        $sheet->fromArray([
            ['Judul Buku', $data['accountKey'] === 'cash' ? 'Buku Kas' : 'Buku Bank'],
            ['INFORMASI REKENING'],
            ['Rekening', $data['account']->nama_akun],
            ['Periode', $data['periodLabel']],
            ['Saldo Awal', null],
            ['Total Uang Masuk', null],
            ['Total Uang Keluar', null],
            ['Saldo Saat Ini', null],
            [],
            ['No. Ref', 'Tanggal', 'Kode COA', 'Deskripsi Transaksi', 'Debit', 'Kredit', 'Saldo'],
        ], null, 'A1');
        $sheet->mergeCells('A2:B2');
        $sheet->setCellValue('B5', $data['openingBalance']);
        $sheet->setCellValue('B6', $data['totalIncome']);
        $sheet->setCellValue('B7', $data['totalExpense']);
        $sheet->setCellValue('B8', $data['currentBalance']);

        $rowNumber = 11;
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
        $lastDataRow = max(10, $rowNumber - 1);
        $sheet->getStyle('A1:B2')->getFont()->setBold(true);
        $sheet->getStyle('A2:B2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
        ]);
        $sheet->getStyle('A3:A8')->getFont()->setBold(true);
        $sheet->getStyle('A10:G10')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '074768']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getStyle('A10:G'.$lastDataRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A3:B8')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);
        if ($transactions->isNotEmpty()) {
            $table = new Table('A10:G'.$lastDataRow, 'BukuKasBank');
            $table->getStyle()
                ->setTheme('TableStyleMedium2')
                ->setShowRowStripes(true);
            $sheet->addTable($table);
        }
        $totalRow = $rowNumber;
        $sheet->mergeCells("A{$totalRow}:D{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL MUTASI PERIODE INI');
        $sheet->setCellValue("E{$totalRow}", $data['totalIncome']);
        $sheet->setCellValue("F{$totalRow}", $data['totalExpense']);
        $sheet->setCellValue("G{$totalRow}", $data['currentBalance']);
        $sheet->getStyle("A{$totalRow}:G{$totalRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '374151']],
                'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '374151']],
            ],
        ]);
        $sheet->getStyle('A10:G'.$totalRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        if ($transactions->isNotEmpty()) {
            foreach (['E', 'F'] as $column) {
                $sheet->getStyle($column.'11:'.$column.$lastDataRow)
                    ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);"-"');
            }
            $sheet->getStyle('G11:G'.$lastDataRow)
                ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);"Rp" 0');
        }
        $sheet->getStyle("E{$totalRow}:G{$totalRow}")
            ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);"Rp" 0');
        $sheet->getStyle('E'.$totalRow.':F'.$totalRow)
            ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);"-"');
        $sheet->getStyle('B5:B8')->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);"Rp" 0');
        $sheet->freezePane('A11');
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

    public function updateTransaction(Request $request, Transaksi $transaction)
    {
        if (is_string($request->input('amount'))) {
            $request->merge([
                'amount' => str_replace('.', '', $request->input('amount')),
            ]);
        }

        $validated = $request->validate([
            'account' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! in_array($value, $this->transactionAccountKeys(), true)
                    && ! preg_match('/^coa-\d+$/', $value)) {
                    $fail('Akun buku besar tidak valid.');
                }
            }],
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:2000,2100'],
            'q' => ['nullable', 'string', 'max:200'],
            'no_ref' => ['required', 'string', 'max:100'],
            'fund_type' => ['required', Rule::in(['cash', 'bank'])],
            'id_deskripsi' => ['nullable', 'integer', 'exists:master_deskripsi,id_deskripsi'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:2000'],
            'amount' => ['required', 'regex:/^\d+$/', 'numeric', 'min:1', 'max:9999999999999'],
            'type' => ['required', Rule::in(['debit', 'kredit'])],
            'coa_id' => ['required', 'integer', 'exists:coa,id_coa'],
            'source_coa_id' => ['required', 'integer', 'exists:coa,id_coa'],
        ]);
        $this->assertTransactionInAccount($transaction, $validated['account']);
        abort_unless((int) $validated['source_coa_id'] === (int) $transaction->id_sumber_coa, 422, 'Akun transaksi tidak sesuai.');
        abort_unless(
            ($validated['fund_type'] === 'cash' && $transaction->sumber_dana === 'kas')
                || ($validated['fund_type'] === 'bank' && $transaction->sumber_dana === 'bank'),
            422,
            'Kategori sumber dana tidak sesuai dengan transaksi.'
        );
        if ((int) $validated['coa_id'] === (int) $validated['source_coa_id']) {
            return redirect()->back()->withErrors([
                'error' => 'Transaksi tidak valid. Akun sumber dan akun lawan tidak boleh sama.',
            ]);
        }

        $details = $transaction->details()->get();
        $sourceDetail = $details->firstWhere('id_coa', $transaction->id_sumber_coa);
        $counterpartDetails = $details->where('id_coa', '!=', $transaction->id_sumber_coa);
        if ($details->contains(fn ($detail) => (int) $detail->id_coa === (int) $transaction->id_sumber_coa)
            && $counterpartDetails->isEmpty()) {
            return redirect()->back()->withErrors([
                'error' => 'Transaksi tidak valid. Akun sumber dan akun lawan tidak boleh sama.',
            ]);
        }
        abort_unless($sourceDetail && $counterpartDetails->count() === 1, 409, 'Transaksi tidak memiliki pasangan jurnal yang dapat diedit.');

        $amount = (int) $validated['amount'];
        $sourceIsDebit = $validated['type'] === 'debit';
        $counterpartDetail = $counterpartDetails->first();
        $expectedCategory = $sourceIsDebit ? 'CASH_IN' : 'CASH_OUT';
        $budgetCandidates = MasterDeskripsi::query()
            ->where('kategori', $expectedCategory)
            ->where('id_coa', $validated['coa_id'])
            ->get();
        $budgetItem = isset($validated['id_deskripsi'])
            ? $budgetCandidates->firstWhere('id_deskripsi', (int) $validated['id_deskripsi'])
            : null;
        if (isset($validated['id_deskripsi']) && ! $budgetItem) {
            return redirect()->back()->withErrors([
                'id_deskripsi' => 'Pos anggaran harus sesuai dengan jenis transaksi dan COA lawan.',
            ]);
        }
        if (! isset($validated['id_deskripsi']) && $budgetCandidates->count() > 1) {
            return redirect()->back()->withErrors([
                'id_deskripsi' => 'COA ini digunakan oleh beberapa lini usaha. Pilih pos anggaran/lini usaha yang sesuai.',
            ]);
        }
        $descriptionId = $budgetItem?->id_deskripsi
            ?? ($budgetCandidates->count() === 1 ? $budgetCandidates->first()->id_deskripsi : null);

        DB::transaction(function () use ($transaction, $sourceDetail, $counterpartDetail, $sourceIsDebit, $amount, $validated, $descriptionId) {
            $transaction->update([
                'no_ref' => trim($validated['no_ref']),
                'tgl_transaksi' => $validated['transaction_date'],
                'id_deskripsi' => $descriptionId,
                'deskripsi' => trim($validated['description']),
            ]);
            $sourceDetail->update([
                'debit' => $sourceIsDebit ? $amount : 0,
                'kredit' => $sourceIsDebit ? 0 : $amount,
            ]);
            $counterpartDetail->update([
                'id_coa' => $validated['coa_id'],
                'debit' => $sourceIsDebit ? 0 : $amount,
                'kredit' => $sourceIsDebit ? $amount : 0,
            ]);
            ActivityLog::record(
                'update',
                'Memperbarui transaksi '.$this->transactionFundLabel($transaction).' TRX-'.str_pad((string) $transaction->id_transaksi, 6, '0', STR_PAD_LEFT).'.'
            );
        });

        return redirect()->route('buku-kas.index')
            ->with('success', 'Transaksi '.$this->transactionBookLabel($transaction).' berhasil diperbarui.');
    }

    public function editTransaction(Request $request, Transaksi $transaction)
    {
        $account = $request->query('account', $transaction->sumber_dana === 'kas' ? 'cash' : (string) $transaction->id_sumber_coa);
        $this->assertTransactionInAccount($transaction, (string) $account);

        $transaction->load(['details.coa', 'budgetItem']);
        $counterpart = $transaction->details->first(
            fn ($detail) => (int) $detail->id_coa !== (int) $transaction->id_sumber_coa
        );

        return view('buku-kas.edit', [
            'transaction' => $transaction,
            'counterpart' => $counterpart?->coa,
            'cashAccounts' => ChartOfAccount::query()->cashSources()->orderBy('kode_akun')->get(['id_coa', 'kode_akun', 'nama_akun']),
            'bankAccounts' => ChartOfAccount::query()->bankSources()->orderBy('kode_akun')->get(['id_coa', 'kode_akun', 'nama_akun']),
            'coaOptions' => ChartOfAccount::query()->whereDoesntHave('children')->orderBy('kode_akun')->get(['id_coa', 'kode_akun', 'nama_akun']),
            'budgetItems' => MasterDeskripsi::query()
                ->orderBy('urutan')
                ->orderBy('nama_deskripsi')
                ->get(['id_deskripsi', 'id_coa', 'nama_deskripsi', 'kategori', 'lini_usaha']),
            'accountKey' => $account,
            'month' => $request->query('month', $transaction->tgl_transaksi->month),
            'year' => $request->query('year', $transaction->tgl_transaksi->year),
            'search' => $request->query('q', ''),
        ]);
    }

    public function destroyTransaction(Request $request, Transaksi $transaction)
    {
        $validated = $request->validate([
            'account' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! in_array($value, $this->transactionAccountKeys(), true)
                    && ! preg_match('/^coa-\d+$/', $value)) {
                    $fail('Akun buku besar tidak valid.');
                }
            }],
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:2000,2100'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $this->assertTransactionInAccount($transaction, $validated['account']);

        DB::transaction(function () use ($transaction) {
            ActivityLog::record(
                'delete',
                'Menghapus transaksi '.($transaction->sumber_dana === 'kas' ? 'kas' : 'bank').' TRX-'.str_pad((string) $transaction->id_transaksi, 6, '0', STR_PAD_LEFT).'.'
            );
            $transaction->delete();
        });

        return redirect()->route('buku-kas.index')
            ->with('success', 'Transaksi '.($transaction->sumber_dana === 'kas' ? 'Buku Kas' : 'Buku Bank').' berhasil dihapus.');
    }

    private function transactionAccountKeys(): array
    {
        return array_merge(
            ['cash'],
            ChartOfAccount::query()->bankSources()->pluck('id_coa')->map(fn ($id) => (string) $id)->all()
        );
    }

    private function assertTransactionInAccount(Transaksi $transaction, string $accountKey): void
    {
        if (str_starts_with($accountKey, 'coa-')) {
            $accountId = (int) substr($accountKey, 4);
            abort_unless(
                $transaction->details()->where('id_coa', $accountId)->exists(),
                404
            );

            return;
        }

        if ($accountKey === 'cash') {
            abort_unless(
                $transaction->sumber_dana === 'kas'
                    && ChartOfAccount::query()->cashSources()->where('id_coa', $transaction->id_sumber_coa)->exists(),
                404
            );

            return;
        }

        $accountId = (int) $accountKey;
        abort_unless(
            $transaction->sumber_dana === 'bank'
                && (int) $transaction->id_sumber_coa === $accountId
                && ChartOfAccount::query()->bankSources()->where('id_coa', $accountId)->exists(),
            404
        );
    }

    private function ledgerRedirectParameters(Request $request, string $accountKey): array
    {
        $parameters = $request->only(['account', 'month', 'year', 'q']);
        if (str_starts_with($accountKey, 'coa-')) {
            unset($parameters['account']);
            $parameters['coa_id'] = (int) substr($accountKey, 4);
        }

        return $parameters;
    }

    private function transactionFundLabel(Transaksi $transaction): string
    {
        return $transaction->sumber_dana === 'kas' ? 'kas' : 'bank';
    }

    private function transactionBookLabel(Transaksi $transaction): string
    {
        return $transaction->sumber_dana === 'kas' ? 'Buku Kas' : 'Buku Bank';
    }

    private function ledgerData(Request $request): array
    {
        $cashAccounts = ChartOfAccount::query()
            ->cashSources()
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun', 'opening_balance']);
        $bankAccounts = ChartOfAccount::query()
            ->bankSources()
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun', 'opening_balance']);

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
            ? $this->accountFamilyIds($ledgerCoaId)
            : ($accountKey === 'cash'
            ? $cashAccounts->pluck('id_coa')->all()
            : [(int) $accountKey]);

        $period = $request->validate([
            'month' => ['sometimes', 'integer', 'between:1,12'],
            'year' => ['sometimes', 'integer', 'between:2000,2100'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $month = (int) ($period['month'] ?? date('m'));
        $year = (int) ($period['year'] ?? date('Y'));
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
        $openingBalance += (float) ChartOfAccount::query()
            ->whereIn('id_coa', $accountIds)
            ->sum('opening_balance');
        $periodMovement = $this->movement($accountIds, $startDate, $endDate, $ledgerCoaId);
        $totalIncome = $periodMovement['debit'];
        $totalExpense = $periodMovement['credit'];
        $currentBalance = $openingBalance + ($normalBalance === 'CREDIT'
            ? $totalExpense - $totalIncome
            : $totalIncome - $totalExpense);

        $query = Transaksi::query()
            ->with(['details.coa', 'budgetItem'])
            ->when($generalLedger, fn (Builder $builder) => $builder->whereHas(
                'details',
                fn (Builder $details) => $details->whereIn('id_coa', $accountIds)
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
                $builder->orWhere('no_ref', 'like', '%'.$search.'%');
                if ($referenceId !== null) {
                    $builder->orWhere('id_transaksi', $referenceId);
                }
            });
        }

        $yearsQuery = Transaksi::query();
        if ($generalLedger) {
            $yearsQuery->whereHas('details', fn (Builder $builder) => $builder->whereIn('id_coa', $accountIds));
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
            'periodLocked' => PeriodLock::query()
                ->where('month', $month)
                ->where('year', $year)
                ->where('is_closed', true)
                ->exists(),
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
    ): array {
        if ($accountIds === []) {
            return ['debit' => 0.0, 'credit' => 0.0];
        }

        $query = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi');
        if ($ledgerCoaId !== null) {
            $query->whereIn('detail_transaksi.id_coa', $accountIds);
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

        $totals = $query->selectRaw('COALESCE(SUM(ABS(detail_transaksi.debit)), 0) as debit')
            ->selectRaw('COALESCE(SUM(ABS(detail_transaksi.kredit)), 0) as credit')
            ->first();

        return ['debit' => (float) $totals->debit, 'credit' => (float) $totals->credit];
    }

    private function ledgerCollection(
        Builder $query,
        array $accountIds,
        float $openingBalance,
        ?int $ledgerCoaId = null,
        string $normalBalance = 'DEBIT',
        ?string $periodStart = null
    ): Collection {
        $items = $query->get();
        if ($items->isEmpty()) {
            return $this->openingBalanceRow($openingBalance);
        }

        return $this->ledgerRows(
            $items,
            $accountIds,
            $openingBalance,
            $ledgerCoaId,
            $normalBalance,
            $periodStart,
            true
        );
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
            $query->whereIn('detail_transaksi.id_coa', $accountIds);
        } else {
            $query->whereIn('transaksi.id_sumber_coa', $accountIds)
                ->whereIn('detail_transaksi.id_coa', $accountIds);
        }

        $movementColumn = $normalBalance === 'CREDIT'
            ? 'ABS(detail_transaksi.kredit) - ABS(detail_transaksi.debit)'
            : 'ABS(detail_transaksi.debit) - ABS(detail_transaksi.kredit)';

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
            $query->whereIn('detail_transaksi.id_coa', $accountIds);
        } else {
            $query->whereIn('transaksi.id_sumber_coa', $accountIds)
                ->whereIn('detail_transaksi.id_coa', $accountIds);
        }
        $movementColumn = $normalBalance === 'CREDIT'
            ? 'ABS(detail_transaksi.kredit) - ABS(detail_transaksi.debit)'
            : 'ABS(detail_transaksi.debit) - ABS(detail_transaksi.kredit)';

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
        ?int $ledgerCoaId = null,
        string $normalBalance = 'DEBIT',
        ?string $periodStart = null,
        bool $includeOpeningRow = true
    ): Collection {
        if ($transactions->isEmpty()) {
            return $includeOpeningRow ? $this->openingBalanceRow($balance) : $transactions;
        }

        $periodOpeningBalance = $balance;
        $first = $transactions->first();
        $balance += $this->movementBefore(
            $accountIds,
            $periodStart ?? $first->tgl_transaksi->copy()->startOfMonth()->format('Y-m-d'),
            $first->tgl_transaksi->format('Y-m-d'),
            $first->id_transaksi,
            $ledgerCoaId,
            $normalBalance
        );
        $previousDate = null;
        $previousId = null;

        $rows = $transactions->map(function (Transaksi $transaction) use (
            $accountIds,
            &$balance,
            &$previousDate,
            &$previousId,
            $ledgerCoaId,
            $normalBalance
        ) {
            $targetIds = $accountIds;
            $targetDetails = $transaction->details->filter(
                fn ($detail) => in_array((int) $detail->id_coa, $targetIds, true)
            );
            $debit = (float) $targetDetails->sum(fn ($detail) => abs((float) $detail->debit));
            $credit = (float) $targetDetails->sum(fn ($detail) => abs((float) $detail->kredit));
            $transactionDate = $transaction->tgl_transaksi->format('Y-m-d');
            if ($previousDate !== null && $previousId !== null) {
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
            $sourceDetail = $transaction->details->firstWhere('id_coa', $transaction->id_sumber_coa);
            $sourceDebit = (float) ($sourceDetail?->debit ?? 0);
            $sourceCredit = (float) ($sourceDetail?->kredit ?? 0);

            return (object) [
                'transactionId' => $transaction->id_transaksi,
                'coaId' => $transaction->id_sumber_coa,
                'reference' => $transaction->no_ref ?: 'TRX-'.str_pad((string) $transaction->id_transaksi, 6, '0', STR_PAD_LEFT),
                'fundType' => $transaction->sumber_dana === 'kas' ? 'cash' : 'bank',
                'budgetId' => $transaction->id_deskripsi,
                'budgetCategory' => $transaction->budgetItem?->kategori,
                'date' => $transaction->tgl_transaksi->format('d/m/Y'),
                'transactionDate' => $transaction->tgl_transaksi->format('Y-m-d'),
                'counterpartCode' => $counterpart?->kode_akun ?? '-',
                'counterpartId' => $counterpart?->id_coa,
                'description' => $transaction->deskripsi,
                'debit' => max($debit - $credit, 0),
                'credit' => max($credit - $debit, 0),
                'type' => $debit >= $credit ? 'debit' : 'kredit',
                'amount' => abs($sourceDebit - $sourceCredit),
                'balance' => $balance,
            ];
        });

        return $includeOpeningRow
            ? $this->openingBalanceRow($periodOpeningBalance)->concat($rows)
            : $rows;
    }

    private function openingBalanceRow(float $openingBalance): Collection
    {
        return collect([(object) [
            'transactionId' => null,
            'coaId' => null,
            'reference' => '-',
            'date' => '-',
            'transactionDate' => null,
            'counterpartCode' => '-',
            'description' => 'Saldo Awal Periode',
            'debit' => 0,
            'credit' => 0,
            'type' => null,
            'amount' => 0,
            'balance' => $openingBalance,
        ]]);
    }

    private function accountFamilyIds(int $accountId): array
    {
        $accountsByParent = ChartOfAccount::query()
            ->get(['id_coa', 'id_ortu'])
            ->groupBy('id_ortu');
        $accountIds = [$accountId];
        $pendingIds = [$accountId];

        while ($pendingIds !== []) {
            $parentId = array_pop($pendingIds);
            foreach ($accountsByParent->get($parentId, collect()) as $child) {
                $childId = (int) $child->id_coa;
                if (! in_array($childId, $accountIds, true)) {
                    $accountIds[] = $childId;
                    $pendingIds[] = $childId;
                }
            }
        }

        return $accountIds;
    }
}
