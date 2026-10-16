<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;

class AnggaranMultiSheetImport implements Import, WithMultipleSheets, SkipsUnknownSheets
{
    use Importable;

    public int $tahun;
    public int $totalUpdated = 0;
    public int $totalSheets = 0;
    public array $sheetResults = [];
    protected array $sheetImports = [];

    public function __construct(int $tahun)
    {
        $this->tahun = $tahun;
    }

    public function sheets(): array
    {
        $monthMap = [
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
        foreach ($monthMap as $name => $bulan) {
            $sheetImport = new SingleSheetAnggaranImport($bulan, $this->tahun, $this);
            $this->sheetImports[$name] = $sheetImport;
            $sheets[$name] = $sheetImport;
        }

        return $sheets;
    }

    public function onUnknownSheet(string|int $sheetName): void
    {
        // Silently skip sheets that don't match month names
    }

    public function collectResults(): void
    {
        $this->totalSheets = 0;
        $this->totalUpdated = 0;
        $this->sheetResults = [];

        foreach ($this->sheetImports as $name => $sheetImport) {
            $count = $sheetImport->getUpdatedCount();
            if ($count > 0) {
                $this->totalSheets++;
                $this->totalUpdated += $count;
                $this->sheetResults[$name] = $count;
            }
        }
    }
}