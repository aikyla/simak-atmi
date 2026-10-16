<?php

namespace App\Imports;

use App\Models\Budget;
use App\Models\MasterDeskripsi;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;

class SingleSheetAnggaranImport implements OnEachRow, WithChunkReading, SkipsEmptyRows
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

    public function onRow(Row $row): void
    {
        $this->rowIndex++;

        $cells = $row->getCellIterator();
        $cells->setIterateOnlyExistingCells(false);

        $rowData = [];
        foreach ($cells as $cell) {
            $rowData[$cell->getColumn()] = $cell->getValue();
        }

        $nama = trim((string) ($rowData['A'] ?? ''));

        if ($this->shouldSkipRow($nama)) {
            return;
        }

        $deskripsi = MasterDeskripsi::whereRaw('LOWER(nama_deskripsi) = ?', [strtolower($nama)])->first();

        if (! $deskripsi) {
            return;
        }

        $m1 = $this->toNominal($rowData['B'] ?? 0);
        $m2 = $this->toNominal($rowData['C'] ?? 0);
        $m3 = $this->toNominal($rowData['D'] ?? 0);
        $m4 = $this->toNominal($rowData['E'] ?? 0);

        if ($m1 === 0.0 && $m2 === 0.0 && $m3 === 0.0 && $m4 === 0.0) {
            return;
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
        if (is_numeric($value)) {
            return round((float) $value, 2);
        }

        $clean = preg_replace('/[^0-9,.-]/', '', (string) $value);
        $clean = str_replace('.', '', $clean);
        $clean = str_replace(',', '.', $clean);

        if ($clean === '' || $clean === '.' || $clean === '-') {
            return 0.0;
        }

        return round((float) $clean, 2);
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function getUpdatedCount(): int
    {
        return $this->updatedCount;
    }
}