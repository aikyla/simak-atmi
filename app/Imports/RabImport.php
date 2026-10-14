<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Import RAB multi-sheet (nama sheet = bulan).
 *
 * @property int   $tahun
 * @property array<int, string> $createdPos
 * @property int   $updatedBudgets
 * @property array<int, string> $unmatched
 * @property int   $skippedRows
 */
class RabImport implements Import, WithMultipleSheets, SkipsUnknownSheets
{
    use Importable;

    public int $tahun;
    public array $createdPos = [];
    public int $updatedBudgets = 0;
    public array $unmatched = [];
    public int $skippedRows = 0;

    public function __construct(int $tahun)
    {
        $this->tahun = $tahun;
    }

    /**
     * @return array<string, \Maatwebsite\Excel\Concerns\Import>
     */
    public function sheets(): array
    {
        $months = [
            'Januari'   => 1,
            'Februari'  => 2,
            'Maret'     => 3,
            'April'     => 4,
            'Mei'       => 5,
            'Juni'      => 6,
            'Juli'      => 7,
            'Agustus'   => 8,
            'September' => 9,
            'Oktober'   => 10,
            'November'  => 11,
            'Desember'  => 12,
        ];

        $sheets = [];
        foreach ($months as $name => $bulan) {
            $sheets[$name] = new RabSheetImport($bulan, $this->tahun, $this);
        }

        return $sheets;
    }

    public function onUnknownSheet(string|int $sheetName): void
    {
        
    }
}
