<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnggaranController extends Controller
{
    public function index(Request $request)
    {
        $tahun = $request->get('tahun', date('Y'));
        $bulan = $request->get('bulan', date('n'));

        $coas = ChartOfAccount::whereNotNull('id_ortu')
            ->whereIn('tipe_akun', ['REVENUE', 'EXPENSE', 'revenue', 'expense'])
            ->orderBy('kode_akun', 'asc')
            ->get();

        $rawBudgets = Budget::where('periode_tah', $tahun)
            ->where('periode_bul', $bulan)
            ->get();

        $existingBudgets = [];
        foreach ($rawBudgets as $b) {
            $existingBudgets[$b->coa_id][$b->minggu_ke] = $b->jumlah_plan;
        }

        return view('anggaran.index', compact('coas', 'existingBudgets', 'tahun', 'bulan'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'tahun' => 'required|numeric|digits:4',
            'bulan' => 'required|numeric|min:1|max:12',
            'anggaran' => 'required|array',
        ]);

        $tahun = $request->tahun;
        $bulan = $request->bulan;
        $userId = Auth::id() ?? 1;

        foreach ($request->anggaran as $coaId => $weeks) {
            $listMinggu = ['minggu_1', 'minggu_2', 'minggu_3', 'minggu_4'];

            foreach ($listMinggu as $mingguKey) {
                $nominalRaw = $weeks[$mingguKey] ?? 0;
                $nominal = (float) str_replace(['.', ','], ['', '.'], $nominalRaw);

                Budget::updateOrCreate(
                    [
                        'coa_id'      => $coaId,
                        'periode_tah' => $tahun,
                        'periode_bul' => $bulan,
                        'minggu_ke'   => $mingguKey,
                    ],
                    [
                        'jumlah_plan' => $nominal,
                        'created_by'  => $userId,
                    ]
                );
            }
        }

        return redirect()->back()->with('success', 'Rencana Anggaran Biaya (RAB) berhasil disimpan!');
    }
}