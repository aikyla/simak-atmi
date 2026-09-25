<?php

namespace App\Http\Controllers;

use App\Models\MasterDeskripsi;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnggaranController extends Controller
{
    /**
     * Tampilan Utama Halaman Input Anggaran
     */
    public function index(Request $request)
    {
        $tahun = (int) $request->get('tahun', date('Y'));
        $bulan = (int) $request->get('bulan', date('n'));

        $deskripsi = MasterDeskripsi::with('coa')
            ->orderBy('kategori', 'asc')
            ->orderBy('urutan', 'asc')
            ->get();

        $rawBudgets = Budget::where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->get();

        $existingBudgets = [];
        foreach ($rawBudgets as $b) {
            $existingBudgets[$b->id_deskripsi] = [
                'minggu_1' => $b->minggu_1,
                'minggu_2' => $b->minggu_2,
                'minggu_3' => $b->minggu_3,
                'minggu_4' => $b->minggu_4,
            ];
        }

        $coas = ChartOfAccount::whereNotNull('id_ortu')
            ->orderBy('kode_akun', 'asc')
            ->get();

        return view('anggaran.index', compact('deskripsis', 'existingBudgets', 'tahun', 'bulan', 'coas'));
    }

    /**
     * Simpan / Update Anggaran Mingguan
     */
    public function store(Request $request)
    {
        $request->validate([
            'tahun' => 'required|numeric',
            'bulan' => 'required|numeric|min:1|max:12',
            'anggaran' => 'required|array',
        ]);

        $tahun = $request->tahun;
        $bulan = $request->bulan;
        $userId = Auth::id() ?? 1;

        foreach ($request->anggaran as $idDeskripsi => $weeks) {
            $m1 = (float) str_replace(['.', ','], ['', '.'], $weeks['minggu_1'] ?? 0);
            $m2 = (float) str_replace(['.', ','], ['', '.'], $weeks['minggu_2'] ?? 0);
            $m3 = (float) str_replace(['.', ','], ['', '.'], $weeks['minggu_3'] ?? 0);
            $m4 = (float) str_replace(['.', ','], ['', '.'], $weeks['minggu_4'] ?? 0);
            $total = $m1 + $m2 + $m3 + $m4;

            // Upsert ke tabel budgets
            Budget::updateOrCreate(
                [
                    'id_deskripsi' => $idDeskripsi,
                    'tahun'        => $tahun,
                    'bulan'        => $bulan,
                ],
                [
                    'minggu_1'       => $m1,
                    'minggu_2'       => $m2,
                    'minggu_3'       => $m3,
                    'minggu_4'       => $m4,
                    'total_anggaran' => $total,
                    'created_by'     => $userId,
                ]
            );
        }

        return redirect()->back()->with('success', 'Rencana Anggaran Biaya (RAB) berhasil disimpan!');
    }

    /**
     * Tambah Pos Deskripsi Kegiatan Baru Kapan Saja
     */
    public function storeDeskripsi(Request $request)
    {
        $request->validate([
            'nama_deskripsi' => 'required|string|max:255',
            'id_coa'         => 'required|exists:coa,id_coa',
            'kategori'       => 'required|in:CASH_IN,CASH_OUT',
        ]);

        MasterDeskripsi::create([
            'nama_deskripsi' => $request->nama_deskripsi,
            'id_coa'         => $request->id_coa,
            'kategori'       => $request->kategori,
            'urutan'         => MasterDeskripsi::max('urutan') + 1,
        ]);

        return redirect()->back()->with('success', 'Pos Deskripsi Kegiatan baru berhasil ditambahkan!');
    }
}