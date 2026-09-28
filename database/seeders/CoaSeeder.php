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


        $handle = fopen($fileCsv, 'r');

        $levelTracker = [];

        $jumlahBaru = 0;
        $jumlahDiperbarui = 0;

        while (($row = fgetcsv($handle, 1000, ';')) !== FALSE) {
            $kodeAkun = null;
            $namaAkun = null;
            $currentLevel = null;

            foreach ($row as $idx => $val) {
                $cleanVal = trim($val);
                if (empty($cleanVal)) continue;

                if (preg_match('/^\d+(\.\d+)+/', $cleanVal)) {
                    $kodeAkun = str_replace(',00', '', $cleanVal);
                    $currentLevel = $idx; 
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

            $idCoa = DB::table('coa')->where('kode_akun', $kodeAkun)->value('id_coa');

            if ($idCoa) {
                DB::table('coa')->where('id_coa', $idCoa)->update([
                    'nama_akun'      => $namaAkun,
                    'id_ortu'        => $idOrtu,
                    'tipe_akun'      => $tipeAkun,
                    'normal_balance' => $normalBalance,
                    'updated_at'     => now(),
                ]);

                $jumlahDiperbarui++;
            } else {
                $idCoa = DB::table('coa')->insertGetId([
                    'kode_akun'      => $kodeAkun,
                    'nama_akun'      => $namaAkun,
                    'id_ortu'        => $idOrtu,
                    'tipe_akun'      => $tipeAkun,
                    'normal_balance' => $normalBalance,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                $jumlahBaru++;
            }

            $levelTracker[$currentLevel] = $idCoa;

            foreach ($levelTracker as $lvl => $id) {
                if ($lvl > $currentLevel) {
                    unset($levelTracker[$lvl]);
                }
            }
        }

        fclose($handle);

        $this->command->info("COA berhasil dipetakan 100% presisi! {$jumlahBaru} akun baru, {$jumlahDiperbarui} akun diperbarui (id_coa tetap).");
    }
}