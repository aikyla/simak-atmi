<?php

namespace App\Imports;

use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import satu sheet (satu bulan) pada file RAB.
 *
 * @property-read int    $bulan
 * @property-read int    $tahun
 * @property-read RabImport $parent
 */
class RabSheetImport implements ToCollection, WithHeadingRow, WithChunkReading, SkipsEmptyRows
{
    public int $bulan;
    public int $tahun;
    protected RabImport $parent;

    public function __construct(int $bulan, int $tahun, RabImport $parent)
    {
        $this->bulan = $bulan;
        $this->tahun = $tahun;
        $this->parent = $parent;
    }

    /**
     * @param Collection<int, array<string, mixed>> $collection
     */
    public function collection(Collection $collection): void
    {
        $defaultCoa = ChartOfAccount::whereNotNull('id_ortu')->orderBy('kode_akun', 'asc')->first();
        $maxUrutan = (int) (MasterDeskripsi::max('urutan') ?? 0);

        DB::transaction(function () use ($collection, $defaultCoa, &$maxUrutan) {
            foreach ($collection as $row) {
                $nama = isset($row['deskripsi_pos_kegiatan_operasional'])
                    ? trim((string) $row['deskripsi_pos_kegiatan_operasional'])
                    : (isset($row['deskripsi']) ? trim((string) $row['deskripsi']) : '');

                if ($nama === '') {
                    continue;
                }

                $deskripsi = MasterDeskripsi::whereRaw('LOWER(nama_deskripsi) = ?', [strtolower($nama)])->first();

                if (! $deskripsi) {
                    if (! $defaultCoa) {
                        $this->parent->unmatched[] = $nama;
                        continue;
                    }
                    $deskripsi = MasterDeskripsi::create([
                        'id_coa'         => $defaultCoa->id_coa,
                        'nama_deskripsi' => $nama,
                        'kategori'       => 'CASH_OUT',
                        'urutan'         => ++$maxUrutan,
                    ]);
                    $this->parent->createdPos[] = $nama;
                }

                $m1 = $this->toNominal($row['minggu_1'] ?? 0);
                $m2 = $this->toNominal($row['minggu_2'] ?? 0);
                $m3 = $this->toNominal($row['minggu_3'] ?? 0);
                $m4 = $this->toNominal($row['minggu_4'] ?? 0);

                if ($m1 === 0.0 && $m2 === 0.0 && $m3 === 0.0 && $m4 === 0.0) {
                    $this->parent->skippedRows++;
                    continue;
                }

                Budget::updateOrCreate(
                    [
                        'id_deskripsi' => $deskripsi->id_deskripsi,
                        'tahun'        => $this->tahun,
                        'bulan'        => $this->bulan,
                    ],
                    [
                        'minggu_1'   => $m1,
                        'minggu_2'   => $m2,
                        'minggu_3'   => $m3,
                        'minggu_4'   => $m4,
                        'created_by' => auth()->id() ?? 1,
                    ]
                );
                $this->parent->updatedBudgets++;
            }
        });
    }

    private function toNominal($value): float
    {
        if (is_numeric($value)) {
            return round((float) $value, 2);
        }

        $clean = preg_replace('/[^0-9,.-]/', '', (string) $value);
        $clean = str_replace('.', '', $clean);
        $clean = str_replace(',', '.', $clean);

        return round((float) $clean, 2);
    }

    public function chunkSize(): int
    {
        return 100;
    }
}
