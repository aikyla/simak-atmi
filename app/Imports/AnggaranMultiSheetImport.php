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

        $monthMap = [
            'JANUARI'   => 1,
            'FEBRUARI'  => 2,
            'MARET'     => 3,
            'APRIL'     => 4,
            'MEI'       => 5,
            'JUNI'      => 6,
            'JULI'      => 7,
            'AGUSTUS'   => 8,
            'SEPTEMBER' => 9,
            'OKTOBER'   => 10,
            'NOVEMBER'  => 11,
            'DESEMBER'  => 12,
        ];

        $sheets = [];
        foreach (array_values($monthMap) as $index => $bulan) {
            $sheetImport = new SingleSheetAnggaranImport($bulan, $this->tahun, $this);
            // Index fallback supports workbooks whose month sheets use a different
            // capitalization while the named aliases preserve month-based mapping.
            $sheets[$index] = $sheetImport;
            $this->sheetImports[$bulan] = $sheetImport;
        }

        foreach ($monthMap as $name => $bulan) {
            $sheetImport = $this->sheetImports[$bulan];
            foreach ([$name, ucfirst(strtolower($name)), strtolower($name)] as $alias) {
                $sheets[$alias] = $sheetImport;
            }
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