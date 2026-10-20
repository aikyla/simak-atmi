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
        $this->sheetImports = [];

        $sheets = [];
        $urutanBulan = [8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6, 7];
        foreach ($urutanBulan as $index => $bulan) {
            $sheetImport = new SingleSheetAnggaranImport($bulan, $this->tahun, $this);
            // The workbook uses a fiscal-year order: August through July.
            $sheets[$index] = $sheetImport;
            $this->sheetImports[$bulan] = $sheetImport;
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