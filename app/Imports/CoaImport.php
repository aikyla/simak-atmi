<?php

namespace App\Imports;

use App\Models\ChartOfAccount;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;

class CoaImport implements OnEachRow, WithChunkReading
{
    public int $created = 0;
    public int $updated = 0;
    public array $errors = [];
    protected ?int $kodeColumn = null;
    protected ?int $namaColumn = null;
    protected ?int $kodeOrtuColumn = null;

    public function onRow(Row $row): void
    {
        $data = array_values($row->toArray(null, false, true));
        $this->detectColumns($data);

        $kodeAkun = $this->normalizeAccountCode($data[$this->kodeColumn ?? 0] ?? '');
        $namaAkun = trim((string) ($data[$this->namaColumn ?? 1] ?? ''));
        $kodeOrtu = $this->normalizeAccountCode($data[$this->kodeOrtuColumn ?? 2] ?? '');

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

    private function detectColumns(array $data): void
    {
        foreach ($data as $index => $value) {
            $heading = strtolower(trim((string) $value));
            $normalized = preg_replace('/[^a-z0-9]/', '', $heading);

            if (str_contains($normalized, 'kodecoa') || str_contains($normalized, 'kodeakun')) {
                $this->kodeColumn = $index;
            } elseif (str_contains($normalized, 'namaakun')) {
                $this->namaColumn = $index;
            } elseif (str_contains($normalized, 'kodeortu') || str_contains($normalized, 'kodeinduk')) {
                $this->kodeOrtuColumn = $index;
            }
        }

        if ($this->kodeColumn !== null && $this->namaColumn !== null) {
            return;
        }

        foreach ($data as $index => $value) {
            $candidate = trim((string) $value);
            if (preg_match('/^\d+(?:\.\d+)+(?:,\d+)?$/', $candidate) === 1) {
                $this->kodeColumn ??= $index;
                $this->namaColumn ??= $this->findNextValueIndex($data, $index);
                break;
            }
        }
    }

    private function findNextValueIndex(array $data, int $start): ?int
    {
        for ($index = $start + 1; $index < count($data); $index++) {
            if (trim((string) ($data[$index] ?? '')) !== '') {
                return $index;
            }
        }

        return null;
    }

    private function normalizeAccountCode(mixed $value): string
    {
        $code = trim((string) $value);

        return preg_replace('/,00$/', '', $code) ?? $code;
    }
}