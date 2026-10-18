<?php

namespace App\Imports;

use App\Models\Budget;
use App\Models\MasterDeskripsi;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class SingleSheetAnggaranImport implements ToCollection, SkipsEmptyRows, WithReadFilter
{
    public int $bulan;
    public int $tahun;
    protected AnggaranMultiSheetImport $parent;
    protected int $rowIndex = 0;
    protected int $updatedCount = 0;

    public function __construct(int $bulan, int $tahun, AnggaranMultiSheetImport $parent)
    {
        $this->bulan = $bulan;
        $this->tahun = $tahun;
        $this->parent = $parent;
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $this->rowIndex++;
            $row = array_values(is_array($row) ? $row : $row->toArray());

            if (empty($row[0]) && empty($row[1])) {
                continue;
            }

            $nama = trim((string) ($row[0] ?? ''));

            if ($this->shouldSkipRow($nama)) {
                continue;
            }

            $deskripsi = MasterDeskripsi::whereRaw('LOWER(nama_deskripsi) = ?', [strtolower($nama)])->first();

            if (! $deskripsi) {
                continue;
            }

            $m1 = $this->toNominal($row[1] ?? 0);
            $m2 = $this->toNominal($row[2] ?? 0);
            $m3 = $this->toNominal($row[3] ?? 0);
            $m4 = $this->toNominal($row[4] ?? 0);

            if ($m1 === 0.0 && $m2 === 0.0 && $m3 === 0.0 && $m4 === 0.0) {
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
                ]
            );
            $this->updatedCount++;
        }
    }

    public function readFilter(): IReadFilter
    {
        return new AnggaranReadFilter;
    }

    private function shouldSkipRow(string $nama): bool
    {
        if ($nama === '') {
            return true;
        }

        $lower = strtolower($nama);

        $skipKeywords = [
            'saldo',
            'penerimaan uang tunai',
            'pengeluaran uang tunai',
            'total penerimaan',
            'total pengeluaran',
            'saldo akhir',
        ];

        foreach ($skipKeywords as $keyword) {
            if (str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function toNominal($value): float
    {
        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        $clean = trim((string) $value);
        if ($clean === '') {
            return 0.0;
        }

        $clean = preg_replace('/[^0-9,.-]/', '', $clean) ?? '';
        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($lastComma !== false) {
            $clean = str_replace(',', '.', $clean);
        } elseif (substr_count($clean, '.') > 1) {
            $clean = str_replace('.', '', $clean);
        } elseif (preg_match('/^-?\d+\.\d{3}$/', $clean) === 1) {
            $clean = str_replace('.', '', $clean);
        }

        if ($clean === '' || $clean === '.' || $clean === '-') {
            return 0.0;
        }

        return round((float) $clean, 2);
    }

    public function getUpdatedCount(): int
    {
        return $this->updatedCount;
    }
}

final class AnggaranReadFilter implements IReadFilter
{
    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row >= 6;
    }
}