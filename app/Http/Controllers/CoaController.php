<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ChartOfAccount;
use App\Models\PeriodLock;
use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Imports\CoaImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class CoaController extends Controller
{
    /**
     * Menampilkan daftar COA
     */
    public function index(Request $request)
    {
        $query = ChartOfAccount::with(['parent', 'children']);

        // Filter Pencarian Kode atau Nama Akun
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_akun', 'like', "%{$search}%")
                  ->orWhere('nama_akun', 'like', "%{$search}%");
            });
        }

        // Filter Berdasarkan Tipe Akun 
        if ($request->has('tipe') && $request->tipe != '') {
            $query->where('tipe_akun', $request->tipe);
        }

        // Urutkan berdasarkan kode akun
        $coas = $query->orderBy('kode_akun', 'asc')->get();
        $this->attachEndingBalances($coas);

        // Ambil semua akun induk untuk pilihan dropdown Modal Tambah/Edit
        $parentAccounts = ChartOfAccount::whereNull('id_ortu')
            ->orWhereHas('children')
            ->orderBy('kode_akun', 'asc')
            ->get();
            
        $periodLocked = PeriodLock::query()
            ->where('month', now()->month)
            ->where('year', now()->year)
            ->where('is_closed', true)
            ->exists();
        $showCoaActions = $coas->isNotEmpty()
            && $request->user()->hasRole('Admin');

        return view('coa.index', compact(
            'coas',
            'parentAccounts',
            'periodLocked',
            'showCoaActions'
        ));
    }

    private function attachEndingBalances($coas): void
    {
        $accounts = ChartOfAccount::query()
            ->orderBy('kode_akun')
            ->get(['id_coa', 'id_ortu', 'opening_balance', 'normal_balance', 'kode_akun']);
        $movements = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->select(
                'detail_transaksi.id_coa',
                DB::raw('SUM(detail_transaksi.debit) as total_debit'),
                DB::raw('SUM(detail_transaksi.kredit) as total_kredit')
            )
            ->groupBy('detail_transaksi.id_coa')
            ->get()
            ->keyBy('id_coa');
        $childrenByParent = $accounts->groupBy('id_ortu');
        $calculating = [];

        $calculate = function ($account) use (&$calculate, $childrenByParent, $movements, &$calculating): float {
            $accountId = (int) $account->id_coa;
            if (isset($calculating[$accountId])) {
                return (float) ($account->ending_balance ?? 0);
            }

            $children = $childrenByParent->get($accountId, collect());
            if ($children->isEmpty()) {
                $movement = $movements->get($accountId);
                $debit = (float) ($movement->total_debit ?? 0);
                $credit = (float) ($movement->total_kredit ?? 0);
                $normalBalance = $account->accounting_normal_balance;
                $account->ending_balance = round(
                    (float) $account->opening_balance
                    + ($normalBalance === 'CREDIT' ? $credit - $debit : $debit - $credit),
                    2
                );

                return $account->ending_balance;
            }

            $calculating[$accountId] = true;
            $account->ending_balance = round($children->sum(fn ($child) => $calculate($child)), 2);
            unset($calculating[$accountId]);

            return $account->ending_balance;
        };

        foreach ($accounts as $account) {
            $calculate($account);
        }

        $balances = $accounts->keyBy('id_coa')->map(fn ($account) => $account->ending_balance);
        foreach ($coas as $account) {
            $account->ending_balance = (float) ($balances->get($account->id_coa) ?? 0);
        }
    }

    /**
     * Menyimpan COA baru ke database
     */
    public function store(Request $request)
    {
        if (is_string($request->input('kode_akun'))) {
            $request->merge(['kode_akun' => trim($request->input('kode_akun'))]);
        }
        $request->merge([
            'opening_balance' => $this->normalizeOpeningBalance($request->input('opening_balance')),
        ]);
        $request->validate([
            'kode_akun' => 'required|string|max:255|unique:coa,kode_akun',
            'nama_akun' => 'required|string|max:255',
            'id_ortu'   => 'nullable|exists:coa,id_coa',
            'opening_balance' => 'nullable|numeric',
        ], [
            'kode_akun.unique' => 'No. COA ini sudah terdaftar. Silakan gunakan nomor COA lain agar tidak terjadi duplikasi.',
        ]);

        // Otomatisasi Tipe Akun & Saldo Normal dari digit pertama kode COA
       $firstDigit = substr(trim($request->kode_akun), 0, 1);

        $typeMap = [
            '1' => ['ASSET', 'DEBIT'],
            '2' => ['LIABILITY', 'CREDIT'],
            '3' => ['EQUITY', 'CREDIT'],
            '4' => ['REVENUE', 'CREDIT'],
            '5' => ['EXPENSE', 'DEBIT'],
            '6' => ['EXPENSE', 'DEBIT'],
            '7' => ['EXPENSE', 'DEBIT'],
            '8' => ['EXPENSE', 'DEBIT'],
            '9' => ['EXPENSE', 'DEBIT'],
        ];

        [$tipeAkun, $normalBalance] = $typeMap[$firstDigit] ?? ['ASSET', 'DEBIT'];

        $coa = ChartOfAccount::create([
            'kode_akun'      => trim($request->kode_akun),
            'nama_akun'      => trim($request->nama_akun),
            'id_ortu'        => $request->id_ortu,
            'tipe_akun'      => $tipeAkun,
            'normal_balance' => $normalBalance,
            'opening_balance' => $request->filled('id_ortu')
                ? (float) $request->input('opening_balance')
                : 0,
        ]);

        ActivityLog::record('create', "Menambahkan akun COA {$coa->nama_akun} dengan kode {$coa->kode_akun}.");

        return redirect()->route('coa.index')->with('success', 'Akun COA berhasil ditambahkan!');
    }

    /**
     * Mengubah data COA
     */
    public function update(Request $request, int $id)
    {
        abort_unless($request->user()?->hasRole('Admin'), 403);
        $coa = ChartOfAccount::findOrFail($id);

        $request->merge([
            'opening_balance' => $this->normalizeOpeningBalance($request->input('opening_balance')),
        ]);
        $request->validate([
            'kode_akun' => 'required|unique:coa,kode_akun,' . $id . ',id_coa',
            'nama_akun' => 'required|string|max:255',
            'id_ortu'   => 'nullable|exists:coa,id_coa',
            'opening_balance' => 'nullable|numeric',
        ]);

        $firstDigit = substr(trim($request->kode_akun), 0, 1);
        $typeMap = [
            '1' => ['ASSET', 'DEBIT'],
            '2' => ['LIABILITY', 'CREDIT'],
            '3' => ['EQUITY', 'CREDIT'],
            '4' => ['REVENUE', 'CREDIT'],
            '5' => ['EXPENSE', 'DEBIT'],
            '6' => ['EXPENSE', 'DEBIT'],
            '7' => ['EXPENSE', 'DEBIT'],
            '8' => ['EXPENSE', 'DEBIT'],
            '9' => ['EXPENSE', 'DEBIT'],
        ];

        [$tipeAkun, $normalBalance] = $typeMap[$firstDigit] ?? ['ASSET', 'DEBIT'];

        $coa->update([
            'kode_akun'      => trim($request->kode_akun),
            'nama_akun'      => trim($request->nama_akun),
            'id_ortu'        => $request->id_ortu,
            'tipe_akun'      => $tipeAkun,
            'normal_balance' => $normalBalance,
            'opening_balance' => $request->filled('id_ortu')
                ? (float) $request->input('opening_balance')
                : 0,
        ]);

        ActivityLog::record(
            'update',
            "Memperbarui akun COA {$coa->nama_akun} dengan kode {$coa->kode_akun}."
        );

        return redirect()->route('coa.index')->with('success', 'Akun COA berhasil diperbarui!');
    }

    private function normalizeOpeningBalance(mixed $value): float
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return 0;
        }

        $value = preg_replace('/[^\d,.-]/', '', $value);
        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace('.', '', $value);
        }

        return (float) $value;
    }

    public function updateBulkBalances(Request $request)
    {
        abort_unless($request->user()?->hasRole('Admin'), 403);

        $validated = $request->validate([
            'saldo_awal' => ['nullable', 'array'],
            'saldo_awal.*' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['saldo_awal'] ?? [] as $coaId => $value) {
                $coa = ChartOfAccount::query()
                    ->whereKey((int) $coaId)
                    ->whereNotNull('id_ortu')
                    ->whereDoesntHave('children')
                    ->lockForUpdate()
                    ->first();

                if (! $coa) {
                    continue;
                }

                $coa->update([
                    'opening_balance' => $this->normalizeOpeningBalance($value),
                ]);
            }

            $this->recalculateHeaderBalances();
        });

        return redirect()->back()->with('success', 'Seluruh saldo awal akun detail berhasil disimpan.');
    }

    private function recalculateHeaderBalances(): void
    {
        $accounts = ChartOfAccount::query()
            ->lockForUpdate()
            ->get(['id_coa', 'id_ortu', 'opening_balance']);
        $accountsById = $accounts->keyBy('id_coa');
        $childrenByParent = $accounts->groupBy('id_ortu');
        $calculating = [];

        $calculateBalance = function (int $accountId) use (
            &$calculateBalance,
            $accountsById,
            $childrenByParent,
            &$calculating
        ): float {
            if (isset($calculating[$accountId])) {
                return (float) ($accountsById->get($accountId)->opening_balance ?? 0);
            }

            $children = $childrenByParent->get($accountId, collect());
            if ($children->isEmpty()) {
                return (float) ($accountsById->get($accountId)->opening_balance ?? 0);
            }

            $calculating[$accountId] = true;
            $total = 0.0;
            foreach ($children as $child) {
                $total += $calculateBalance((int) $child->id_coa);
            }
            unset($calculating[$accountId]);

            ChartOfAccount::query()
                ->whereKey($accountId)
                ->update(['opening_balance' => $total]);

            return $total;
        };

        foreach ($accounts as $account) {
            if ($childrenByParent->has($account->id_coa)) {
                $calculateBalance((int) $account->id_coa);
            }
        }
    }

    /**
     * Menghapus COA
     */
    public function destroy(Request $request, int $id)
    {
        abort_unless($request->user()?->hasRole('Admin'), 403);
        $coa = ChartOfAccount::findOrFail($id);

        // Jangan hapus jika akun ini punya sub-akun (anak)
        $hasChildren = ChartOfAccount::where('id_ortu', $id)->exists();
        if ($hasChildren) {
            return redirect()->route('coa.index')->with('error', 'Gagal menghapus! Akun ini merupakan Akun Induk dari sub-akun lain.');
        }

        if (
            Transaksi::query()->where('id_sumber_coa', $coa->id_coa)->exists()
            || DetailTransaksi::query()->where('id_coa', $coa->id_coa)->exists()
        ) {
            return redirect()->back()->withErrors([
                'error' => 'Gagal menghapus! Akun COA ini sudah terhubung dengan riwayat transaksi aktif.',
            ]);
        }

        $coa->delete();

        ActivityLog::record(
            'delete',
            "Menghapus akun COA {$coa->nama_akun} dengan kode {$coa->kode_akun}."
        );

        return redirect()->route('coa.index')->with('success', 'Akun COA berhasil dihapus!');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|extensions:xlsx,xls,csv|max:5120',
        ]);

        $import = new CoaImport();
        Excel::import($import, $request->file('file'));

        $messages = [];
        if ($import->created > 0) {
            $messages[] = "{$import->created} akun COA baru dibuat.";
        }
        if ($import->updated > 0) {
            $messages[] = "{$import->updated} akun COA diperbarui.";
        }
        if (count($import->errors) > 0) {
            $messages[] = count($import->errors) . ' baris gagal: ' . implode('; ', array_slice($import->errors, 0, 5));
        }
        if ($messages === []) {
            $messages[] = '0 akun COA diproses. Pastikan file memiliki kolom Kode COA dan Nama Akun.';
        }

        ActivityLog::record(
            'update',
            "Import COA: {$import->created} dibuat, {$import->updated} diperbarui."
        );

        return redirect()->route('coa.index')->with('success', implode(' ', $messages));
    }
}