<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\MasterDeskripsi;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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

        // Fitur "Salin Struktur Bulan Lalu": jika diminta, muat nilai anggaran dari bulan/tahun sebelumnya
        // sebagai nilai awal tabel (belum tersimpan sampai user menekan Simpan Anggaran).
        if ($request->filled('copy_from_bulan') && $request->filled('copy_from_tahun')) {
            $sourceBudgets = Budget::where('tahun', (int) $request->get('copy_from_tahun'))
                ->where('bulan', (int) $request->get('copy_from_bulan'))
                ->get();

            foreach ($sourceBudgets as $b) {
                if (! isset($existingBudgets[$b->id_deskripsi])) {
                    $existingBudgets[$b->id_deskripsi] = [
                        'minggu_1' => $b->minggu_1,
                        'minggu_2' => $b->minggu_2,
                        'minggu_3' => $b->minggu_3,
                        'minggu_4' => $b->minggu_4,
                    ];
                }
            }
        }

        $coas = ChartOfAccount::whereNotNull('id_ortu')
            ->where('kode_akun', '!=', '1.120.250')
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

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        // Sheet contoh "Oktober" sebagai panduan struktur multi-sheet per bulan
        $sheet->setTitle('Oktober');
        $sheet->fromArray([
            ['Deskripsi / Pos Kegiatan Operasional', 'Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
            ['Tuition Mahasiswa', 0, 0, 0, 0],
            ['Kegiatan Operasional', 0, 0, 0, 0],
        ], null, 'A1');

        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setWidth(38);
        }
        foreach (range(1, 2) as $row) {
            $sheet->getStyle("A{$row}:E{$row}")->getFont()->setBold(true);
        }

        $fileName = 'Template-RAB-Anggaran.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'  => 'required|file|mimes:xlsx,xls|max:5120',
            'tahun' => 'required|numeric|digits:4',
        ]);

        $tahun = (int) $request->input('tahun');
        $uploaded = $request->file('file');
        $spreadsheet = IOFactory::load($uploaded->getPathname());

        $monthMap = [
            'januari' => 1, 'jan' => 1, 'februari' => 2, 'feb' => 2,
            'maret' => 3, 'mar' => 3, 'april' => 4, 'apr' => 4,
            'mei' => 5, 'juni' => 6, 'jun' => 6, 'juli' => 7, 'jul' => 7,
            'agustus' => 8, 'agu' => 8, 'agt' => 8, 'september' => 9, 'sep' => 9,
            'oktober' => 10, 'okt' => 10, 'november' => 11, 'nop' => 11, 'nov' => 11,
            'desember' => 12, 'des' => 12,
        ];

        $createdPos = [];
        $updatedBudgets = 0;
        $skippedRows = 0;
        $unmatched = [];

        DB::transaction(function () use ($spreadsheet, $monthMap, $tahun, &$createdPos, &$updatedBudgets, &$skippedRows, &$unmatched) {
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $bulan = $monthMap[strtolower(trim($sheet->getTitle()))] ?? null;
                if (! $bulan) {
                    continue; // sheet bukan nama bulan -> dilewati
                }

                $rows = $sheet->toArray(null, true, true, false);
                if (empty($rows)) {
                    continue;
                }

                foreach ($rows as $index => $row) {
                    $nama = isset($row[0]) ? trim((string) $row[0]) : '';
                    if ($nama === '' || $index === 0 || stripos($nama, 'Deskripsi') === 0 || stripos($nama, 'Pos Kegiatan') === 0) {
                        continue; // baris kosong / header
                    }

                    // Auto-match nama pos ke master_deskripsi (case-insensitive)
                    $deskripsi = MasterDeskripsi::whereRaw('LOWER(nama_deskripsi) = ?', [strtolower($nama)])->first();

                    if (! $deskripsi) {
                        // Pos baru: butuh COA penampung. Cari COA default yang tersedia.
                        $defaultCoa = ChartOfAccount::whereNotNull('id_ortu')->orderBy('kode_akun', 'asc')->first();
                        if (! $defaultCoa) {
                            $unmatched[] = $nama;
                            continue;
                        }
                        $maxUrutan = (int) (MasterDeskripsi::max('urutan') ?? 0);
                        $deskripsi = MasterDeskripsi::create([
                            'id_coa'         => $defaultCoa->id_coa,
                            'nama_deskripsi' => $nama,
                            'kategori'       => 'CASH_OUT',
                            'urutan'         => $maxUrutan + 1,
                        ]);
                        $createdPos[] = $nama;
                    }

                    $m1 = $this->toNominal($row[1] ?? 0);
                    $m2 = $this->toNominal($row[2] ?? 0);
                    $m3 = $this->toNominal($row[3] ?? 0);
                    $m4 = $this->toNominal($row[4] ?? 0);

                    if ($m1 === 0.0 && $m2 === 0.0 && $m3 === 0.0 && $m4 === 0.0) {
                        $skippedRows++;
                        continue;
                    }

                    Budget::updateOrCreate(
                        [
                            'id_deskripsi' => $deskripsi->id_deskripsi,
                            'tahun'        => $tahun,
                            'bulan'        => $bulan,
                        ],
                        [
                            'minggu_1'    => $m1,
                            'minggu_2'    => $m2,
                            'minggu_3'    => $m3,
                            'minggu_4'    => $m4,
                            'created_by'  => Auth::id() ?? 1,
                        ]
                    );
                    $updatedBudgets++;
                }
            }
        });

        ActivityLog::record(
            'update',
            "Import Excel RAB tahun {$tahun}: {$updatedBudgets} baris anggaran diperbarui"
            . (count($createdPos) ? ', ' . count($createdPos) . ' pos baru dibuat' : '') . '.'
        );

        $messages = ["Import Excel berhasil. {$updatedBudgets} baris anggaran diperbarui."];
        if (count($createdPos)) {
            $messages[] = count($createdPos) . ' pos kegiatan baru didaftarkan otomatis (COA default).';
        }
        if (count($unmatched)) {
            $messages[] = count($unmatched) . ' baris dilewati (tidak ada COA penampung): ' . implode(', ', array_slice($unmatched, 0, 5));
        }
        if ($skippedRows) {
            $messages[] = "{$skippedRows} baris dilewati karena seluruh nominal kosong.";
        }

        return $this->redirectToAnggaran($request)->with('success', implode(' ', $messages));
    }

    public function store(Request $request)
    {
        $anggaran = [];

        foreach ((array) $request->input('anggaran', []) as $idDeskripsi => $weeks) {
            foreach ((array) $weeks as $minggu => $nilai) {
                $anggaran[$idDeskripsi][$minggu] = $this->toNominal($nilai);
            }
        }

        $request->merge([
            'tahun'    => (int) $request->input('tahun'),
            'bulan'    => (int) $request->input('bulan'),
            'anggaran' => $anggaran,
        ]);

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

        if (Gate::denies('manage-anggaran')) {
            foreach ($request->anggaran as $idDeskripsi => $weeks) {
                $existingBudget = Budget::query()
                    ->where('id_deskripsi', $idDeskripsi)
                    ->where('tahun', $request->tahun)
                    ->where('bulan', $request->bulan)
                    ->first();

                if (! $existingBudget) {
                    continue;
                }

                $submittedWeeks = [
                    round((float) ($weeks['minggu_1'] ?? 0), 2),
                    round((float) ($weeks['minggu_2'] ?? 0), 2),
                    round((float) ($weeks['minggu_3'] ?? 0), 2),
                    round((float) ($weeks['minggu_4'] ?? 0), 2),
                ];
                $savedWeeks = [
                    round((float) $existingBudget->minggu_1, 2),
                    round((float) $existingBudget->minggu_2, 2),
                    round((float) $existingBudget->minggu_3, 2),
                    round((float) $existingBudget->minggu_4, 2),
                ];

                if ($submittedWeeks !== $savedWeeks) {
                    throw ValidationException::withMessages([
                        'anggaran' => 'Staf hanya dapat menambahkan anggaran baru dan tidak dapat mengubah anggaran yang sudah tersimpan.',
                    ]);
                }
            }
        }

        $tahun = (int) $request->tahun;
        $bulan = (int) $request->bulan;
        $userId = Auth::id() ?? 1;

        $idValid = MasterDeskripsi::pluck('id_deskripsi')->flip();
        $deskripsiNama = MasterDeskripsi::whereIn('id_deskripsi', array_keys($request->anggaran))
            ->pluck('nama_deskripsi', 'id_deskripsi');

        $jumlahTersimpan = 0;
        $jumlahDiperbarui = 0;

        DB::transaction(function () use ($request, $tahun, $bulan, $userId, $idValid, $deskripsiNama, &$jumlahTersimpan, &$jumlahDiperbarui) {
            foreach ($request->anggaran as $idDeskripsi => $weeks) {
                if (! isset($idValid[$idDeskripsi])) {
                    continue;
                }

                $anggaranTersimpan = Budget::where('id_deskripsi', $idDeskripsi)
                    ->where('tahun', $tahun)
                    ->where('bulan', $bulan)
                    ->first();

                $m1 = round((float) ($weeks['minggu_1'] ?? 0), 2);
                $m2 = round((float) ($weeks['minggu_2'] ?? 0), 2);
                $m3 = round((float) ($weeks['minggu_3'] ?? 0), 2);
                $m4 = round((float) ($weeks['minggu_4'] ?? 0), 2);
                if ($anggaranTersimpan && [
                    round((float) $anggaranTersimpan->minggu_1, 2),
                    round((float) $anggaranTersimpan->minggu_2, 2),
                    round((float) $anggaranTersimpan->minggu_3, 2),
                    round((float) $anggaranTersimpan->minggu_4, 2),
                ] === [$m1, $m2, $m3, $m4]) {
                    continue;
                }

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
                        'created_by'     => $userId,
                    ]
                );

                $activityType = $anggaranTersimpan ? 'update' : 'create';
                $verb = $anggaranTersimpan ? 'Memperbarui' : 'Menambahkan';
                ActivityLog::record(
                    $activityType,
                    "{$verb} anggaran RAB untuk {$deskripsiNama->get($idDeskripsi)} sebesar Rp ".number_format($total, 0, ',', '.').'.'
                );

                $anggaranTersimpan ? $jumlahDiperbarui++ : $jumlahTersimpan++;
            }
        });

        $pesan = 'Rencana Anggaran Biaya (RAB) berhasil disimpan!';

        return redirect()
            ->route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('success', $pesan);
    }

    private function toNominal($value)
    {
        if ($value === null || $value === '' || is_array($value)) {
            return 0.0;
        }

        $value = preg_replace('/[^0-9,.]/', '', (string) $value);

        if ($value === '' || $value === '.') {
            return 0.0;
        }

        if (str_contains($value, ',')) {
            $parts = explode(',', $value);
            $desimal = array_pop($parts);
            $value = str_replace('.', '', implode('', $parts)) . '.' . $desimal;
        } elseif (preg_match('/^(\d+)\.(\d{1,2})$/', $value)) {
        } else {
            $value = str_replace('.', '', $value);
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

        $item = MasterDeskripsi::create([
            'nama_deskripsi' => trim($request->nama_deskripsi),
            'id_coa'         => $request->id_coa,
            'kategori'       => $request->kategori,
            'urutan'         => (int) MasterDeskripsi::max('urutan') + 1,
        ]);

        $this->reindexUrutan();

        ActivityLog::record(
            'create',
            "Menambahkan pos RAB {$item->nama_deskripsi} untuk ".($item->kategori === 'CASH_IN' ? 'uang masuk' : 'uang keluar').'.'
        );

        return $this->redirectToAnggaran($request)
            ->with('success', 'Pos Deskripsi Kegiatan baru berhasil ditambahkan!');
    }

    public function updateDeskripsi(Request $request, int $id)
    {
        $deskripsi = MasterDeskripsi::findOrFail($id);

        $request->validate([
            'nama_deskripsi' => 'required|string|max:255',
            'id_coa'         => 'required|exists:coa,id_coa',
            'kategori'       => 'required|in:CASH_IN,CASH_OUT',
        ]);

        $previousName = $deskripsi->nama_deskripsi;
        $deskripsi->update([
            'nama_deskripsi' => trim($request->nama_deskripsi),
            'id_coa'         => $request->id_coa,
            'kategori'       => $request->kategori,
        ]);

        $this->reindexUrutan();

        ActivityLog::record(
            'update',
            $previousName === $deskripsi->nama_deskripsi
                ? "Memperbarui pos RAB {$deskripsi->nama_deskripsi}."
                : "Mengubah nama pos RAB dari {$previousName} menjadi {$deskripsi->nama_deskripsi}."
        );

        return $this->redirectToAnggaran($request)
            ->with('success', 'Pos Deskripsi Kegiatan berhasil diperbarui!');
    }

    public function updateUrutan(Request $request)
    {
        $request->validate([
            'id'   => 'required|exists:master_deskripsi,id_deskripsi',
            'arah' => 'required|in:up,down',
        ]);

        $item = MasterDeskripsi::findOrFail($request->id);

        $semua = MasterDeskripsi::orderBy('urutan')->orderBy('id_deskripsi')->pluck('id_deskripsi')->all();
        $sekelompok = MasterDeskripsi::where('kategori', $item->kategori)
            ->orderBy('urutan')
            ->orderBy('id_deskripsi')
            ->pluck('id_deskripsi')
            ->all();

        $posisi = array_search($item->id_deskripsi, $sekelompok);
        $target = $request->arah === 'up' ? $posisi - 1 : $posisi + 1;

        if ($target < 0 || $target >= count($sekelompok)) {
            return $this->redirectToAnggaran($request)->with(
                'error',
                $request->arah === 'up'
                    ? 'Pos ini sudah berada di urutan teratas.'
                    : 'Pos ini sudah berada di urutan terbawah.'
            );
        }

        $tukarDengan = $sekelompok[$target];
        $posisiAsal = array_search($item->id_deskripsi, $semua);
        $posisiTukar = array_search($tukarDengan, $semua);

        [$semua[$posisiAsal], $semua[$posisiTukar]] = [$semua[$posisiTukar], $semua[$posisiAsal]];

        DB::transaction(function () use ($semua) {
            foreach ($semua as $urutan => $id) {
                MasterDeskripsi::where('id_deskripsi', $id)->update(['urutan' => $urutan + 1]);
            }
        });

        ActivityLog::record(
            'update',
            "Mengubah urutan pos RAB {$item->nama_deskripsi}."
        );

        return $this->redirectToAnggaran($request)->with('success', 'Urutan pos deskripsi berhasil diperbarui!');
    }


    public function destroyDeskripsi(Request $request, int $id)
    {
        $deskripsi = MasterDeskripsi::findOrFail($id);
        $deleted = DB::transaction(function () use ($deskripsi) {
            $deskripsi->newQuery()
                ->whereKey($deskripsi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($deskripsi->budgets()->exists() || $deskripsi->transaksi()->exists()) {
                return false;
            }

            return $deskripsi->delete();
        });

        if (! $deleted) {
            return $this->redirectToAnggaran($request)
                ->with('error', 'Pos RAB tidak dapat dihapus karena sudah digunakan oleh anggaran atau transaksi.');
        }

        ActivityLog::record(
            'delete',
            "Menghapus pos RAB {$deskripsi->nama_deskripsi}."
        );

        $this->reindexUrutan();

        return $this->redirectToAnggaran($request)
            ->with('success', 'Pos "' . $deskripsi->nama_deskripsi . '" berhasil dihapus.');
    }


    private function reindexUrutan(): void
    {
        $ids = MasterDeskripsi::orderBy('urutan')->orderBy('id_deskripsi')->pluck('id_deskripsi')->all();

        foreach ($ids as $urutan => $id) {
            MasterDeskripsi::where('id_deskripsi', $id)->where('urutan', '!=', $urutan + 1)
                ->update(['urutan' => $urutan + 1]);
        }
    }

    private function redirectToAnggaran(Request $request)
    {
        $tahun = $request->filled('tahun') ? (int) $request->tahun : (int) date('Y');
        $bulan = $request->filled('bulan') ? (int) $request->bulan : (int) date('n');
        $bulan = max(1, min(12, $bulan));

        return redirect()->route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]);
    }

}