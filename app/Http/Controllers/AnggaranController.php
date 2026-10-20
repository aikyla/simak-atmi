<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\MasterDeskripsi;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\PeriodLock;
use App\Imports\AnggaranMultiSheetImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Cache\CacheManager;
use Maatwebsite\Excel\Excel as ExcelReader;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Settings;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AnggaranController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->get('tahun', date('Y'));
        $bulan = (int) $request->get('bulan', date('n'));

        $rawBudgets = Budget::where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->get();

        $periodDescriptionIds = $rawBudgets
            ->pluck('id_deskripsi')
            ->filter()
            ->unique();
        $deskripsis = MasterDeskripsi::with('coa')
            ->whereIn('id_deskripsi', $periodDescriptionIds)
            ->orderBy('urutan', 'asc')
            ->get();

        $cashInItems = $deskripsis->where('kategori', 'CASH_IN');
        $cashOutItems = $deskripsis->where('kategori', 'CASH_OUT');
        $periodLocked = PeriodLock::query()
            ->where('month', $bulan)
            ->where('year', $tahun)
            ->where('is_closed', true)
            ->exists();

        $existingBudgets = [];
        foreach ($rawBudgets as $b) {
            $existingBudgets[$b->id_deskripsi] = [
                'id_budget' => $b->id_budget,
                'minggu_1' => $b->minggu_1,
                'minggu_2' => $b->minggu_2,
                'minggu_3' => $b->minggu_3,
                'minggu_4' => $b->minggu_4,
            ];
        }

        if ($request->filled('copy_from_bulan') && $request->filled('copy_from_tahun') && Gate::allows('create-anggaran')) {
            $sourceBudgets = Budget::where('tahun', (int) $request->get('copy_from_tahun'))
                ->where('bulan', (int) $request->get('copy_from_bulan'))
                ->get();

            foreach ($sourceBudgets as $b) {
                if (! isset($existingBudgets[$b->id_deskripsi])) {
                    $existingBudgets[$b->id_deskripsi] = [
                        'id_budget' => null,
                        'minggu_1' => $b->minggu_1,
                        'minggu_2' => $b->minggu_2,
                        'minggu_3' => $b->minggu_3,
                        'minggu_4' => $b->minggu_4,
                    ];
                }
            }

            $copiedDescriptionIds = collect($sourceBudgets)
                ->pluck('id_deskripsi')
                ->filter()
                ->unique();
            $deskripsis = MasterDeskripsi::with('coa')
                ->whereIn('id_deskripsi', $periodDescriptionIds->merge($copiedDescriptionIds))
                ->orderBy('urutan', 'asc')
                ->get();
            $cashInItems = $deskripsis->where('kategori', 'CASH_IN');
            $cashOutItems = $deskripsis->where('kategori', 'CASH_OUT');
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
            'coas',
            'periodLocked'
        ));
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('RAB Template');

        $header = [
            'Deskripsi / Pos Kegiatan Operasional',
            'Minggu 1 Planing',
            'Minggu 2 Planing',
            'Minggu 3 Planing',
            'Minggu 4 Planing'
        ];

        $data = [
            $header,
            ['SALDO', 0, 0, 0, 0],
            ['PENERIMAAN UANG TUNAI (CASH-IN)', '', '', '', ''],
            ['Tuition Mahasiswa', 0, 0, 0, 0],
            ['Kegiatan Operasional', 0, 0, 0, 0],
            ['Lain-lain', 0, 0, 0, 0],
            ['TOTAL PENERIMAAN UANG TUNAI', 0, 0, 0, 0],
            ['PENGELUARAN UANG TUNAI (CASH OUT)', '', '', '', ''],
            ['Gaji & Honorarium', 0, 0, 0, 0],
            ['Operasional Kantor', 0, 0, 0, 0],
            ['Pembelian Aset', 0, 0, 0, 0],
            ['Lain-lain', 0, 0, 0, 0],
            ['TOTAL PENGELUARAN UANG TUNAI', 0, 0, 0, 0],
            ['SALDO AKHIR', 0, 0, 0, 0],
        ];

        $sheet->fromArray($data, null, 'A1');

        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setWidth(40);
        }
        $sheet->getColumnDimension('A')->setWidth(50);

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '2F5496']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

        $subHeaderStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D6E4F0']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A3:E3')->applyFromArray($subHeaderStyle);
        $sheet->getStyle('A8:E8')->applyFromArray($subHeaderStyle);

        $totalStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A7:E7')->applyFromArray($totalStyle);
        $sheet->getStyle('A12:E12')->applyFromArray($totalStyle);

        $saldoStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '548235']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A2:E2')->applyFromArray($saldoStyle);
        $sheet->getStyle('A13:E13')->applyFromArray($saldoStyle);

        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A4:E6')->applyFromArray($dataStyle);
        $sheet->getStyle('A9:E11')->applyFromArray($dataStyle);

        for ($row = 4; $row <= 6; $row++) {
            $sheet->getStyle("B{$row}:E{$row}")->getNumberFormat()->setFormatCode('#,##0');
        }
        for ($row = 9; $row <= 11; $row++) {
            $sheet->getStyle("B{$row}:E{$row}")->getNumberFormat()->setFormatCode('#,##0');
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

        $cacheManager = app(CacheManager::class);
        $cacheManager->forgetDrivers();
        $cellCache = $cacheManager->driver(CacheManager::DRIVER_MEMORY);
        $cellCache->clear();
        Settings::setCache($cellCache);

        $import = new AnggaranMultiSheetImport($tahun);
        $readerType = strtolower($request->file('file')->getClientOriginalExtension()) === 'xlsx'
            ? ExcelReader::XLSX
            : ExcelReader::XLS;

        Excel::import($import, $request->file('file'), null, $readerType);

        $import->collectResults();

        $totalUpdated = $import->totalUpdated;
        $totalSheets = $import->totalSheets;

        $sheetDetails = [];
        foreach ($import->sheetResults as $sheetName => $count) {
            if ($count > 0) {
                $sheetDetails[] = "{$sheetName}: {$count} baris";
            }
        }

        $detailMsg = $sheetDetails ? ' (' . implode(', ', $sheetDetails) . ')' : '';

        ActivityLog::record(
            'update',
            "Import Excel RAB tahun {$tahun}: {$totalUpdated} baris anggaran diperbarui{$detailMsg}."
        );

        $message = "Import Excel berhasil. {$totalUpdated} baris anggaran diperbarui dari {$totalSheets} sheet{$detailMsg}.";

        return $this->redirectToAnggaran($request)->with('success', $message);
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
                $periode = "bulan {$this->namaBulan($bulan)} {$tahun}";
                $rincianBaru = $this->formatRincianMingguan([$m1, $m2, $m3, $m4]);
                $rincianLama = $anggaranTersimpan
                    ? $this->formatRincianMingguan([
                        (float) $anggaranTersimpan->minggu_1,
                        (float) $anggaranTersimpan->minggu_2,
                        (float) $anggaranTersimpan->minggu_3,
                        (float) $anggaranTersimpan->minggu_4,
                    ])
                    : null;
                $detailPerubahan = $rincianLama
                    ? " dari {$rincianLama} menjadi {$rincianBaru}"
                    : " dengan rincian {$rincianBaru}";
                ActivityLog::record(
                    $activityType,
                    "{$verb} anggaran RAB {$periode} untuk {$deskripsiNama->get($idDeskripsi)}"
                    ." sebesar Rp ".number_format($total, 0, ',', '.').$detailPerubahan.'.'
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

    private function namaBulan(int $bulan): string
    {
        return [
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
        ][$bulan] ?? (string) $bulan;
    }

    private function formatRincianMingguan(array $mingguan): string
    {
        $rincian = [];
        foreach ($mingguan as $index => $nilai) {
            $rincian[] = 'M'.($index + 1).' Rp'.number_format((float) $nilai, 0, ',', '.');
        }

        return implode(', ', $rincian);
    }

    public function storeDeskripsi(Request $request)
    {
        $request->merge([
            'bulan' => $request->input('month', $request->input('bulan')),
            'tahun' => $request->input('year', $request->input('tahun')),
        ]);
        $request->validate([
            'nama_deskripsi' => 'required|string|max:255',
            'id_coa'         => 'required|exists:coa,id_coa',
            'kategori'       => 'required|in:CASH_IN,CASH_OUT',
            'bulan'          => 'required|integer|between:1,12',
            'tahun'          => 'required|integer|between:2000,2100',
        ]);

        [$item, $budget] = DB::transaction(function () use ($request) {
            $item = MasterDeskripsi::create([
                'nama_deskripsi' => trim($request->nama_deskripsi),
                'id_coa'         => $request->id_coa,
                'kategori'       => $request->kategori,
                'urutan'         => (int) MasterDeskripsi::max('urutan') + 1,
            ]);

            $budget = Budget::updateOrCreate(
                [
                    'id_deskripsi' => $item->id_deskripsi,
                    'bulan' => (int) $request->bulan,
                    'tahun' => (int) $request->tahun,
                ],
                [
                    'minggu_1' => 0,
                    'minggu_2' => 0,
                    'minggu_3' => 0,
                    'minggu_4' => 0,
                    'created_by' => Auth::id(),
                ]
            );

            return [$item, $budget];
        });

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
            'id'   => 'required|exists:budgets,id_budget',
            'arah' => 'required|in:up,down',
            'tahun' => 'required|integer',
            'bulan' => 'required|integer|between:1,12',
        ]);

        $budget = Budget::query()
            ->whereKey($request->id)
            ->where('tahun', $request->tahun)
            ->where('bulan', $request->bulan)
            ->firstOrFail();
        $item = MasterDeskripsi::findOrFail($budget->id_deskripsi);

        $periodDescriptionIds = Budget::query()
            ->where('tahun', $request->tahun)
            ->where('bulan', $request->bulan)
            ->pluck('id_deskripsi');
        $semua = MasterDeskripsi::whereIn('id_deskripsi', $periodDescriptionIds)
            ->orderBy('urutan')
            ->orderBy('id_deskripsi')
            ->pluck('id_deskripsi')
            ->all();
        $sekelompok = MasterDeskripsi::whereIn('id_deskripsi', $periodDescriptionIds)
            ->where('kategori', $item->kategori)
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
            $deskripsi = $deskripsi->newQuery()
                ->whereKey($deskripsi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($deskripsi->transaksi()->exists()) {
                return false;
            }

            $budgets = $deskripsi->budgets()->lockForUpdate()->get([
                'id_budget',
                'minggu_1',
                'minggu_2',
                'minggu_3',
                'minggu_4',
            ]);

            $hasNonZeroBudget = $budgets->contains(function (Budget $budget): bool {
                return collect([
                    $budget->minggu_1,
                    $budget->minggu_2,
                    $budget->minggu_3,
                    $budget->minggu_4,
                ])->contains(fn ($amount): bool => (float) $amount !== 0.0);
            });

            if ($hasNonZeroBudget) {
                return false;
            }

            $deskripsi->budgets()->delete();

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
        $tahun = $request->filled('year')
            ? (int) $request->year
            : ($request->filled('tahun') ? (int) $request->tahun : (int) date('Y'));
        $bulan = $request->filled('month')
            ? (int) $request->month
            : ($request->filled('bulan') ? (int) $request->bulan : (int) date('n'));
        $bulan = max(1, min(12, $bulan));

        return redirect()->route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]);
    }

}