<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ChartOfAccount;
use App\Models\PeriodLock;
use App\Imports\CoaImport;
use Illuminate\Http\Request;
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
        $coas = $query->orderBy('kode_akun', 'asc')->paginate(50);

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

    /**
     * Menyimpan COA baru ke database
     */
    public function store(Request $request)
    {
        $request->validate([
            'kode_akun' => 'required|unique:coa,kode_akun',
            'nama_akun' => 'required|string|max:255',
            'id_ortu'   => 'nullable|exists:coa,id_coa',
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

        $request->validate([
            'kode_akun' => 'required|unique:coa,kode_akun,' . $id . ',id_coa',
            'nama_akun' => 'required|string|max:255',
            'id_ortu'   => 'nullable|exists:coa,id_coa',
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
        ]);

        ActivityLog::record(
            'update',
            "Memperbarui akun COA {$coa->nama_akun} dengan kode {$coa->kode_akun}."
        );

        return redirect()->route('coa.index')->with('success', 'Akun COA berhasil diperbarui!');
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