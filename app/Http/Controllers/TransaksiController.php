<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ChartOfAccount;
use App\Models\DetailTransaksi;
use App\Models\MasterDeskripsi;
use App\Models\PeriodLock;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

class TransaksiController extends Controller
{
    public function index()
    {
        $periodLocked = PeriodLock::query()
            ->where('month', now()->month)
            ->where('year', now()->year)
            ->where('is_closed', true)
            ->exists();
        $cashSourceAccounts = $this->cashSourceAccounts();
        $bankAccounts = $this->bankSourceAccounts();

        $counterpartAccounts = ChartOfAccount::query()
            ->whereNotNull('id_ortu')
            ->where('kode_akun', '!=', '1.120.250')
            ->whereDoesntHave('children')
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun']);

        $budgetItems = MasterDeskripsi::query()
            ->orderBy('urutan')
            ->orderBy('nama_deskripsi')
            ->get(['id_deskripsi', 'id_coa', 'nama_deskripsi', 'kategori', 'lini_usaha']);
        $businessLines = MasterDeskripsi::BUSINESS_LINES;

        return view('transaksi.index', compact(
            'cashSourceAccounts',
            'bankAccounts',
            'counterpartAccounts',
            'budgetItems',
            'businessLines',
            'periodLocked'
        ));
    }

    public function store(Request $request)
    {
        $rows = $this->validatedRows($request);
        $this->saveRows($rows, $request);

        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil disimpan.');
    }

    public function storeBulk(Request $request)
    {
        $rows = $this->validatedRows($request);
        $this->saveRows($rows, $request);

        return redirect()->route('transaksi.index')->with('success', count($rows).' transaksi berhasil disimpan.');
    }

    public function checkPeriodLock(Request $request)
    {
        if ($request->user()?->hasRole('Admin')) {
            return response()->json(['locked' => false]);
        }

        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);

        $locked = PeriodLock::query()
            ->where('month', $validated['month'])
            ->where('year', $validated['year'])
            ->where('is_closed', true)
            ->exists();

        return response()->json(['locked' => $locked]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xls,xlsx,csv', 'max:5120'],
        ]);

        if (strtolower($request->file('file')->getClientOriginalExtension()) === 'xlsx' && ! class_exists(\ZipArchive::class)) {
            throw ValidationException::withMessages([
                'file' => 'Fitur membaca .xlsx memerlukan ekstensi PHP zip. Aktifkan ekstensi tersebut lalu coba kembali.',
            ]);
        }

        try {
            $filePath = $request->file('file')->getRealPath();
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $worksheetsInfo = call_user_func(
                [$reader, 'listWorksheetInfo'],
                $filePath
            );
            $worksheetInfo = $worksheetsInfo[0] ?? null;
            if (
                count($worksheetsInfo) !== 1
                ||
                ! $worksheetInfo
                || $worksheetInfo['totalRows'] > 101
                || $worksheetInfo['totalColumns'] > 8
            ) {
                throw ValidationException::withMessages([
                    'file' => 'File hanya boleh berisi maksimal 100 baris transaksi dan 8 kolom.',
                ]);
            }

            $spreadsheet = $reader->load($filePath);
            $sheetRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (SpreadsheetReaderException $exception) {
            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Pastikan file tidak rusak dan memakai format .xls atau .xlsx.',
            ]);
        }

        if (count($sheetRows) < 2) {
            throw ValidationException::withMessages(['file' => 'File harus berisi judul kolom dan minimal satu baris transaksi.']);
        }

        $requiredHeaders = [
            'no ref',
            'tanggal',
            'sumber',
            'jenis',
            'kode coa lawan',
            'deskripsi',
            'nominal',
        ];
        $headers = array_map(fn ($value) => mb_strtolower(trim((string) $value)), $sheetRows[0]);
        $headerPositions = [];
        foreach ($requiredHeaders as $header) {
            $position = array_search($header, $headers, true);
            if ($position === false) {
                throw ValidationException::withMessages([
                    'file' => 'Kolom wajib tidak lengkap. Gunakan kolom: '.implode(', ', $requiredHeaders).', pos anggaran (opsional; pos rab lama tetap diterima).',
                ]);
            }
            $headerPositions[$header] = $position;
        }
        $sourcePosition = array_search('kode coa sumber', $headers, true);
        if ($sourcePosition === false) {
            $sourcePosition = array_search('kode rekening bank', $headers, true);
        }
        if ($sourcePosition === false) {
            throw ValidationException::withMessages([
                'file' => 'Kolom kode coa sumber wajib tersedia dan berisi akun kas atau rekening bank sesuai sumber dana.',
            ]);
        }
        $budgetPosition = array_search('pos anggaran', $headers, true);
        if ($budgetPosition === false) {
            $budgetPosition = array_search('pos rab', $headers, true);
        }

        $accountsByCode = ChartOfAccount::query()->get(['id_coa', 'kode_akun'])->keyBy('kode_akun');
        $rows = [];
        foreach (array_slice($sheetRows, 1) as $index => $line) {
            if (count(array_filter($line, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $rowNumber = $index + 2;
            $fund = mb_strtolower(trim((string) ($line[$headerPositions['sumber']] ?? '')));
            $type = mb_strtolower(trim((string) ($line[$headerPositions['jenis']] ?? '')));
            $fundType = in_array($fund, ['kas', 'cash', 'buku kas'], true) ? 'cash'
                : (in_array($fund, ['bank', 'buku bank'], true) ? 'bank' : '');
            $transactionType = in_array($type, ['masuk', 'uang masuk', 'income'], true) ? 'income'
                : (in_array($type, ['keluar', 'uang keluar', 'expense'], true) ? 'expense' : '');
            $sourceCode = trim((string) ($line[$sourcePosition] ?? ''));
            $counterpartCode = trim((string) ($line[$headerPositions['kode coa lawan']] ?? ''));
            $dateValue = $line[$headerPositions['tanggal']] ?? '';
            if (is_numeric($dateValue)) {
                $dateSerial = (float) $dateValue;
                $dateValue = $dateSerial > 0 && $dateSerial < 2958466
                    ? SpreadsheetDate::excelToDateTimeObject($dateSerial)->format('Y-m-d')
                    : '';
            }

            $rows[] = [
                'transaction_date' => (string) $dateValue,
                'no_ref' => trim((string) ($line[array_search('no ref', $headers, true)] ?? '')),
                'fund_type' => $fundType,
                'source_coa_id' => $accountsByCode->get($sourceCode)?->id_coa,
                'type' => $transactionType,
                'counterpart_coa_id' => $accountsByCode->get($counterpartCode)?->id_coa,
                'description' => trim((string) ($line[$headerPositions['deskripsi']] ?? '')),
                'amount' => $line[$headerPositions['nominal']] ?? '',
                'id_deskripsi' => $budgetPosition === false ? null : ($line[$budgetPosition] ?? null),
                '_row_number' => $rowNumber,
            ];
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Tidak ada baris transaksi yang dapat diimpor.']);
        }

        foreach ($rows as $row) {
            $date = date_create($row['transaction_date']);
            if ($date && PeriodLock::query()
                ->where('month', (int) $date->format('n'))
                ->where('year', (int) $date->format('Y'))
                ->where('is_closed', true)
                ->exists()) {
                throw ValidationException::withMessages([
                    'file' => 'Periode bulan ini telah dikunci oleh Admin, data tidak dapat ditambah atau diubah.',
                ]);
            }
        }

        foreach ($rows as &$row) {
            $lineNumber = $row['_row_number'];
            foreach (['fund_type', 'type', 'counterpart_coa_id'] as $field) {
                if (empty($row[$field])) {
                    throw ValidationException::withMessages([
                        'file' => "Data sumber, jenis, atau kode COA pada baris {$lineNumber} tidak dikenali.",
                    ]);
                }
            }

            $row['amount'] = $this->normalizeAmountInput($row['amount']);
            if ($row['id_deskripsi'] !== null && $row['id_deskripsi'] !== '' && ! is_numeric($row['id_deskripsi'])) {
                $budget = MasterDeskripsi::where('nama_deskripsi', trim((string) $row['id_deskripsi']))
                    ->where('kategori', $row['type'] === 'income' ? 'CASH_IN' : 'CASH_OUT')
                    ->first();
                if (! $budget) {
                    throw ValidationException::withMessages([
                        'file' => "Pos anggaran pada baris {$lineNumber} tidak ditemukan. Isi dengan nama pos yang tersedia atau kosongkan.",
                    ]);
                }
                $row['id_deskripsi'] = $budget->id_deskripsi;
            }
            if ($row['id_deskripsi'] === '') {
                $row['id_deskripsi'] = null;
            }
            if (is_numeric($row['id_deskripsi']) && (float) $row['id_deskripsi'] === (float) (int) $row['id_deskripsi']) {
                $row['id_deskripsi'] = (int) $row['id_deskripsi'];
            }
            unset($row['_row_number']);
        }
        unset($row);

        $rows = $this->validateAndNormalizeRows($rows);
        $this->saveRows($rows, $request);

        return redirect()->route('transaksi.index')->with('success', count($rows).' transaksi berhasil diimpor.');
    }

    private function validatedRows(Request $request): array
    {
        $rows = $request->input('transactions', []);
        if (! is_array($rows)) {
            $rows = [];
        }

        foreach ($rows as &$row) {
            if (isset($row['amount']) && is_string($row['amount'])) {
                $row['amount'] = $this->normalizeAmountInput($row['amount']);
            }
        }
        unset($row);

        return $this->validateAndNormalizeRows($rows);
    }

    private function normalizeAmountInput(mixed $value): mixed
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return floor($value) === $value ? sprintf('%.0f', $value) : (string) $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        $amount = preg_replace('/\s+/', '', trim(str_ireplace('rp', '', $value)));
        if (preg_match('/^\d+$/', $amount)) {
            return $amount;
        }
        if (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            return str_replace('.', '', $amount);
        }

        return $amount;
    }

    private function validateAndNormalizeRows(array $rows): array
    {
        $cashSourceAccounts = $this->cashSourceAccounts()->pluck('id_coa')->map(fn ($id) => (string) $id);
        $bankAccounts = $this->bankSourceAccounts()
            ->pluck('id_coa')
            ->map(fn ($id) => (string) $id);
        $counterpartAccounts = $this->counterpartAccounts();
        $budgetMappingsByCoa = MasterDeskripsi::query()
            ->whereNotNull('id_coa')
            ->get(['id_deskripsi', 'id_coa', 'kategori', 'lini_usaha'])
            ->groupBy(fn (MasterDeskripsi $item) => $item->kategori.':'.$item->id_coa);

        $validator = Validator::make(['transactions' => $rows], [
            'transactions' => ['required', 'array', 'min:1', 'max:100'],
            'transactions.*.no_ref' => ['required', 'string', 'max:100'],
            'transactions.*.transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'transactions.*.fund_type' => ['required', 'in:cash,bank'],
            'transactions.*.source_coa_id' => ['required', 'integer'],
            'transactions.*.type' => ['required', 'in:income,expense'],
            'transactions.*.counterpart_coa_id' => ['required', 'integer', 'in:'.implode(',', $counterpartAccounts->keys()->all())],
            'transactions.*.description' => ['required', 'string', 'max:2000'],
            'transactions.*.amount' => ['required', 'regex:/^\d+$/', 'numeric', 'min:1', 'max:9999999999999'],
            'transactions.*.id_deskripsi' => ['nullable', 'integer', 'exists:master_deskripsi,id_deskripsi'],
        ], [
            'transactions.max' => 'Maksimal 100 transaksi dapat disimpan sekaligus.',
            'transactions.*.source_coa_id.required' => 'Pilih akun sumber kas atau rekening bank.',
            'transactions.*.counterpart_coa_id.in' => 'Pilih COA lawan berupa akun detail.',
            'transactions.*.amount.regex' => 'Nominal harus berupa angka rupiah yang valid.',
            'transactions.*.amount.min' => 'Nominal harus lebih besar dari nol.',
        ]);

        $validator->after(function ($validator) use ($rows, $cashSourceAccounts, $bankAccounts, $budgetMappingsByCoa) {
            foreach ($rows as $index => $row) {
                $sourceValue = $row['source_coa_id'] ?? null;
                $sourceId = is_scalar($sourceValue) ? (string) $sourceValue : '';
                $validSources = ($row['fund_type'] ?? null) === 'bank' ? $bankAccounts : $cashSourceAccounts;
                if ($sourceId !== '' && ! $validSources->contains($sourceId)) {
                    $validator->errors()->add("transactions.{$index}.source_coa_id", 'Akun sumber tidak sesuai dengan kategori kas/bank yang dipilih.');
                }

                $counterpartValue = $row['counterpart_coa_id'] ?? null;
                if (
                    $sourceId !== ''
                    && is_scalar($counterpartValue)
                    && $sourceId === (string) $counterpartValue
                ) {
                    $validator->errors()->add(
                        "transactions.{$index}.counterpart_coa_id",
                        'Akun sumber dan akun lawan transaksi tidak boleh sama.'
                    );
                }

                $budgetId = $row['id_deskripsi'] ?? null;
                $expectedCategory = ($row['type'] ?? null) === 'income' ? 'CASH_IN' : 'CASH_OUT';
                if ($budgetId && isset($row['type'])) {
                    $budget = MasterDeskripsi::find($budgetId);
                    if ($budget && $budget->kategori !== $expectedCategory) {
                        $validator->errors()->add("transactions.{$index}.id_deskripsi", 'Pos anggaran harus sesuai dengan jenis uang masuk/keluar.');
                    }
                    if (
                        $budget
                        && $budget->id_coa
                        && isset($row['counterpart_coa_id'])
                        && (int) $budget->id_coa !== (int) $row['counterpart_coa_id']
                    ) {
                        $validator->errors()->add("transactions.{$index}.id_deskripsi", 'COA transaksi tidak sesuai dengan COA pada pos anggaran yang dipilih.');
                    }
                }
                if (
                    ! $budgetId
                    && isset($row['counterpart_coa_id'])
                    && $budgetMappingsByCoa->get($expectedCategory.':'.$row['counterpart_coa_id'], collect())->count() > 1
                ) {
                    $validator->errors()->add(
                        "transactions.{$index}.id_deskripsi",
                        'COA ini digunakan oleh beberapa lini usaha. Pilih pos anggaran/lini usaha yang sesuai.'
                    );
                }
            }
        });

        $validated = $validator->validate()['transactions'];
        $uniqueCoaMappings = MasterDeskripsi::uniqueCoaMappings();

        return array_values(array_map(function ($row) use ($uniqueCoaMappings) {
            unset($row['_row_number']);
            $row['amount'] = (int) $row['amount'];
            $row['id_deskripsi'] = ($row['id_deskripsi'] ?? null) ?: null;

            if ($row['id_deskripsi'] === null) {
                $expectedCategory = $row['type'] === 'income' ? 'CASH_IN' : 'CASH_OUT';
                $mapping = $uniqueCoaMappings[$expectedCategory.':'.$row['counterpart_coa_id']] ?? null;
                $row['id_deskripsi'] = $mapping?->id_deskripsi;
            }

            return $row;
        }, $validated));
    }

    private function saveRows(array $rows, Request $request): void
    {
        $budgetNames = MasterDeskripsi::query()
            ->whereIn('id_deskripsi', collect($rows)->pluck('id_deskripsi')->filter()->unique())
            ->pluck('nama_deskripsi', 'id_deskripsi');

        DB::transaction(function () use ($rows, $request, $budgetNames) {
            if (! $request->user()?->hasRole('Admin')) {
                foreach ($rows as $row) {
                    $date = date_create($row['transaction_date']);
                    if ($date && PeriodLock::query()
                        ->where('month', (int) $date->format('n'))
                        ->where('year', (int) $date->format('Y'))
                        ->where('is_closed', true)
                        ->exists()) {
                        throw ValidationException::withMessages([
                            'transactions' => 'Gagal menyimpan. Terdapat transaksi pada periode yang telah dikunci Admin.',
                        ]);
                    }
                }
            }

            foreach ($rows as $row) {
                $amount = $row['amount'];
                $sourceIsDebit = $row['type'] === 'income';
                $details = [
                    [
                        'id_coa' => $row['source_coa_id'],
                        'debit' => $sourceIsDebit ? $amount : 0,
                        'kredit' => $sourceIsDebit ? 0 : $amount,
                    ],
                    [
                        'id_coa' => $row['counterpart_coa_id'],
                        'debit' => $sourceIsDebit ? 0 : $amount,
                        'kredit' => $sourceIsDebit ? $amount : 0,
                    ],
                ];
                $totalDebit = array_sum(array_column($details, 'debit'));
                $totalCredit = array_sum(array_column($details, 'kredit'));
                if ($totalDebit !== $totalCredit) {
                    throw ValidationException::withMessages([
                        'transactions' => 'Total debit dan kredit setiap transaksi harus sama.',
                    ]);
                }

                $transaksi = Transaksi::create([
                    'no_ref' => trim($row['no_ref']),
                    'tgl_transaksi' => $row['transaction_date'],
                    'sumber_dana' => $row['fund_type'] === 'cash' ? 'kas' : 'bank',
                    'id_sumber_coa' => $row['source_coa_id'],
                    'id_deskripsi' => $row['id_deskripsi'],
                    'deskripsi' => trim($row['description']),
                    'created_by' => Auth::id(),
                ]);

                foreach ($details as $detail) {
                    DetailTransaksi::create([
                        'id_transaksi' => $transaksi->id_transaksi,
                        ...$detail,
                    ]);
                }

                ActivityLog::create([
                    'id_user' => Auth::id(),
                    'tipe_aktivitas' => 'create',
                    'deskripsi' => $this->activityDescription(
                        $row,
                        $budgetNames->get($row['id_deskripsi'])
                    ),
                    'ip_address' => $request->ip(),
                ]);
            }
        });
    }

    private function activityDescription(array $row, ?string $budgetName): string
    {
        $type = $row['type'] === 'income' ? 'uang masuk' : 'uang keluar';
        $fund = $row['fund_type'] === 'cash' ? 'kas' : 'bank';
        $purpose = $budgetName;
        $purposeDescription = $purpose ? " untuk {$purpose}" : '';
        $amount = number_format($row['amount'], 0, ',', '.');

        return "Membuat transaksi {$fund} {$type} sebesar Rp {$amount}{$purposeDescription}.";
    }

    private function counterpartAccounts()
    {
        return ChartOfAccount::query()
            ->whereNotNull('id_ortu')
            ->where('kode_akun', '!=', '1.120.250')
            ->whereDoesntHave('children')
            ->pluck('id_coa')
            ->flip();
    }

    private function cashSourceAccounts()
    {
        return ChartOfAccount::query()
            ->whereNotNull('id_ortu')
            ->whereHas('parent', fn ($query) => $query->whereIn('kode_akun', ['1.110.100', '1.110.200']))
            ->whereDoesntHave('children')
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun']);
    }

    private function bankSourceAccounts()
    {
        return ChartOfAccount::query()
            ->bankSources()
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun']);
    }
}
