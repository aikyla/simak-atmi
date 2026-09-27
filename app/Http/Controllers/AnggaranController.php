<?php

namespace App\Http\Controllers;

use App\Models\MasterDeskripsi;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnggaranController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->get('tahun', date('Y'));
        $bulan = (int) $request->get('bulan', date('n'));

        $deskripsis = MasterDeskripsi::with('coa')
            ->orderBy('urutan', 'asc')
            ->get();

        $cashInItems = $deskripsis->where('kategori', 'CASH_IN');
        $cashOutItems = $deskripsis->where('kategori', 'CASH_OUT');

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

        return view('anggaran.index', compact(
            'cashInItems',
            'cashOutItems',
            'existingBudgets',
            'tahun',
            'bulan',
            'coas'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tahun' => 'required|numeric|digits:4',
            'bulan' => 'required|numeric|min:1|max:12',
            'anggaran' => 'required|array',
            'anggaran.*' => 'array',
            'anggaran.*.minggu_1' => 'nullable|numeric|min:0',
            'anggaran.*.minggu_2' => 'nullable|numeric|min:0',
            'anggaran.*.minggu_3' => 'nullable|numeric|min:0',
            'anggaran.*.minggu_4' => 'nullable|numeric|min:0',
        ]);

        $tahun = (int) $request->tahun;
        $bulan = (int) $request->bulan;
        $userId = Auth::id() ?? 1;

        $idValid = MasterDeskripsi::pluck('id_deskripsi')->flip();

        DB::transaction(function () use ($request, $tahun, $bulan, $userId, $idValid) {
            foreach ($request->anggaran as $idDeskripsi => $weeks) {
                if (! isset($idValid[$idDeskripsi])) {
                    continue;
                }

                $m1 = $this->toNominal($weeks['minggu_1'] ?? 0);
                $m2 = $this->toNominal($weeks['minggu_2'] ?? 0);
                $m3 = $this->toNominal($weeks['minggu_3'] ?? 0);
                $m4 = $this->toNominal($weeks['minggu_4'] ?? 0);
                $total = $m1 + $m2 + $m3 + $m4;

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
        });

        return redirect()
            ->route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('success', 'Rencana Anggaran Biaya (RAB) berhasil disimpan!');
    }

    private function toNominal($value)
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $value = preg_replace('/[^0-9,.-]/', '', (string) $value);

        if (str_contains($value, ',')) {
            $parts = explode(',', $value);
            $last = array_pop($parts);
            $value = implode('', $parts) . '.' . $last;
        }

        return round((float) $value, 2);
    }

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