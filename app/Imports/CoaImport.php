<?php

namespace App\Imports;

use App\Models\ChartOfAccount;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;

class CoaImport implements OnEachRow, WithHeadingRow, WithChunkReading
{
    public int $created = 0;
    public int $updated = 0;
    public array $errors = [];

    public function onRow(Row $row): void
    {
        $data = $row->toArray();

        $kodeAkun = trim((string) ($data['kode_akun'] ?? ''));
        $namaAkun = trim((string) ($data['nama_akun'] ?? ''));
        $kodeOrtu = trim((string) ($data['kode_ortu'] ?? ''));

        if ($kodeAkun === '' || $namaAkun === '') {
            return;
        }

        $idOrtu = null;
        if ($kodeOrtu !== '') {
            $parent = ChartOfAccount::where('kode_akun', $kodeOrtu)->first();
            if ($parent) {
                $idOrtu = $parent->id_coa;
            } else {
                $this->errors[] = "Akun induk dengan kode '{$kodeOrtu}' tidak ditemukan untuk {$kodeAkun} - {$namaAkun}";
                return;
            }
        }

        $firstDigit = substr($kodeAkun, 0, 1);
        $typeMap = [
            '1' => ['ASSET', 'DEBIT'],
            '2' => ['LIABILITY', 'CREDIT'],
            '3' => ['EQUITY', 'CREDIT'],
            '4' => ['REVENUE', 'CREDIT'],
            '5' => ['EXPENSE', 'DEBIT'],
            '6' => ['EXPENSE', 'DEBIT'],
            '7' => ['EXPENSE', 'DEBIT'],
            '8' => ['EXPENSE', 'DEBIT'],
            '9' => ['EXPENSE', 'DEBIT'],
        ];
        [$tipeAkun, $normalBalance] = $typeMap[$firstDigit] ?? ['ASSET', 'DEBIT'];

        $existing = ChartOfAccount::where('kode_akun', $kodeAkun)->first();

        if ($existing) {
            $existing->update([
                'nama_akun'      => $namaAkun,
                'id_ortu'        => $idOrtu,
                'tipe_akun'      => $tipeAkun,
                'normal_balance' => $normalBalance,
            ]);
            $this->updated++;
        } else {
            ChartOfAccount::create([
                'kode_akun'      => $kodeAkun,
                'nama_akun'      => $namaAkun,
                'id_ortu'        => $idOrtu,
                'tipe_akun'      => $tipeAkun,
                'normal_balance' => $normalBalance,
            ]);
            $this->created++;
        }
    }

    public function chunkSize(): int
    {
        return 100;
    }
}