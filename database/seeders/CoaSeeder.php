<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoaSeeder extends Seeder
{
    public function run()
    {
        $fileCsv = database_path('seeders/coa.csv');

        if (!file_exists($fileCsv)) {
            $this->command->error("File coa.csv tidak ditemukan di folder database/seeders!");
            return;
        }

        // Reset database
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('coa')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $handle = fopen($fileCsv, 'r');

        // Tracker Indentasi Level => ID Akun
        $levelTracker = [];

        while (($row = fgetcsv($handle, 1000, ';')) !== FALSE) {
            $kodeAkun = null;
            $namaAkun = null;
            $currentLevel = null;

            foreach ($row as $idx => $val) {
                $cleanVal = trim($val);
                if (empty($cleanVal)) continue;

                if (preg_match('/^\d+(\.\d+)+/', $cleanVal)) {
                    $kodeAkun = str_replace(',00', '', $cleanVal);
                    $currentLevel = $idx; // Indentasi kolom dari Excel
                } elseif ($kodeAkun && !$namaAkun) {
                    $namaAkun = $cleanVal;
                }
            }

            if (!$kodeAkun || !$namaAkun) continue;

            $idOrtu = null;
            for ($l = $currentLevel - 1; $l >= 0; $l--) {
                if (isset($levelTracker[$l])) {
                    $idOrtu = $levelTracker[$l];
                    break;
                }
            }

            // Tipe Akun & Saldo Normal dari digit pertama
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

            $insertedId = DB::table('coa')->insertGetId([
                'kode_akun'      => $kodeAkun,
                'nama_akun'      => $namaAkun,
                'id_ortu'        => $idOrtu,
                'tipe_akun'      => $tipeAkun,
                'normal_balance' => $normalBalance,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            $levelTracker[$currentLevel] = $insertedId;

            foreach ($levelTracker as $lvl => $id) {
                if ($lvl > $currentLevel) {
                    unset($levelTracker[$lvl]);
                }
            }
        }

        fclose($handle);
        $this->command->info("Data COA & Hirarki Induk/Anak (id_ortu) berhasil dipetakan 100% presisi!");
    }
}