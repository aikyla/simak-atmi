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

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('coa')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $handle = fopen($fileCsv, 'r');
        $parentTracker = []; 

        while (($row = fgetcsv($handle, 1000, ';')) !== FALSE) {
            $kodeAkun = '';
            $namaAkun = '';

            foreach ($row as $val) {
                $cleanVal = trim($val);
                if (empty($cleanVal)) continue;

                if (preg_match('/^\d+(\.\d+)+/', $cleanVal)) {
                    $kodeAkun = str_replace(',00', '', $cleanVal);
                } elseif (!empty($kodeAkun) && empty($namaAkun)) {
                    $namaAkun = $cleanVal;
                }
            }

            if (empty($kodeAkun)) continue;

            $idOrtu = null;
            $parts = explode('.', $kodeAkun); 

            if (count($parts) == 3) {
                $p1 = $parts[0];
                $p2 = $parts[1];
                $p3 = $parts[2];

                if ($p3 !== '000') {
                    $parentCodeSub = $p1 . '.' . $p2 . '.' . substr($p3, 0, 1) . '00';
                    $parentCodeMain = $p1 . '.' . $p2 . '.000';

                    if (isset($parentTracker[$parentCodeSub])) {
                        $idOrtu = $parentTracker[$parentCodeSub];
                    } elseif (isset($parentTracker[$parentCodeMain])) {
                        $idOrtu = $parentTracker[$parentCodeMain];
                    }
                } elseif ($p2 !== '000') {
                    $parentCodeGroup = $p1 . '.' . substr($p2, 0, 1) . '00.000';
                    if (isset($parentTracker[$parentCodeGroup])) {
                        $idOrtu = $parentTracker[$parentCodeGroup];
                    }
                }
            }

            $firstDigit = substr($kodeAkun, 0, 1);
            $typeMap = [
                '1' => 'ASSET', '2' => 'LIABILITY', '3' => 'EQUITY',
                '4' => 'REVENUE', '5' => 'EXPENSE', '6' => 'EXPENSE',
                '7' => 'EXPENSE', '8' => 'EXPENSE', '9' => 'EXPENSE'
            ];

            $newId = DB::table('coa')->insertGetId([
                'kode_akun'      => $kodeAkun,
                'nama_akun'      => $namaAkun,
                'id_ortu'        => $idOrtu,
                'tipe_akun'      => $typeMap[$firstDigit] ?? 'ASSET',
                'normal_balance' => in_array($firstDigit, ['2', '3', '4']) ? 'CREDIT' : 'DEBIT',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            $parentTracker[$kodeAkun] = $newId;
        }

        fclose($handle);
        $this->command->info("Data COA & Hirarki Induk/Anak (id_ortu) berhasil diimpor!");
    }
}