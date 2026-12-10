<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use Illuminate\Database\Seeder;
use RuntimeException;

class RabBusinessLineSeeder extends Seeder
{
    public function run(): void
    {
        $this->syncArsAccounts();

        $items = [
            ['TRAINING', 'Pendapatan Training', '4.130.530', 'CASH_IN'],
            ['TRAINING', 'Biaya Pengadaan Training', '5.130.570', 'CASH_OUT'],
            ['TRAINING', 'Inventaris Training', '1.500.190', 'CASH_OUT'],

            ['PRODUKSI', 'Pendapatan Bengkel', '4.130.610', 'CASH_IN'],
            ['PRODUKSI', 'Biaya Material', '5.210.100', 'CASH_OUT'],
            ['PRODUKSI', 'Biaya Standarpart', '5.210.200', 'CASH_OUT'],
            ['PRODUKSI', 'Biaya Supplies', '5.230.160', 'CASH_OUT'],
            ['PRODUKSI', 'Potongan Pembelian', '5.210.300', 'CASH_OUT'],
            ['PRODUKSI', 'Inventaris Bengkel', '1.500.170', 'CASH_OUT'],
            ['PRODUKSI', 'Ongkos Angkut dan Bea Masuk', '5.210.400', 'CASH_OUT'],
            ['PRODUKSI', 'Proses Produksi (Subcon)', '5.230.180', 'CASH_OUT'],
            ['PRODUKSI', 'Perjalanan Dinas', '6.280.510', 'CASH_OUT'],
            ['PRODUKSI', 'Packing/Kemasan', '6.120.400', 'CASH_OUT'],
            ['PRODUKSI', 'Transport/Pengiriman', '5.230.170', 'CASH_OUT'],

            ['ARS', 'Jasa ARS', '4.130.661', 'CASH_IN'],
            ['ARS', 'Penjualan ARS', '4.130.662', 'CASH_IN'],
            ['ARS', 'Biaya ARS', '5.130.631', 'CASH_OUT'],
            ['ARS', 'Biaya Material ARS', '5.130.632', 'CASH_OUT'],
            ['ARS', 'Biaya Standarpart ARS', '5.130.633', 'CASH_OUT'],
            ['ARS', 'Biaya Supplies ARS', '5.130.634', 'CASH_OUT'],
            ['ARS', 'Proses Produksi (Subcon) ARS', '5.130.635', 'CASH_OUT'],
            ['ARS', 'Packing/Kemasan ARS', '5.130.636', 'CASH_OUT'],
            ['ARS', 'Biaya Bahan Bakar/Pelumas ARS', '5.130.637', 'CASH_OUT'],
            ['ARS', 'Transport ARS', '5.130.638', 'CASH_OUT'],
        ];

        $nextOrder = (int) MasterDeskripsi::max('urutan');

        foreach ($items as [$line, $name, $accountCode, $category]) {
            $account = ChartOfAccount::query()->where('kode_akun', $accountCode)->first();
            if (! $account) {
                throw new RuntimeException("COA {$accountCode} is missing; run CoaSeeder before RabBusinessLineSeeder.");
            }

            $description = MasterDeskripsi::query()
                ->where('nama_deskripsi', $name)
                ->where('kategori', $category)
                ->first();

            if ($description) {
                $description->update([
                    'id_coa' => $account->id_coa,
                    'nama_deskripsi' => $name,
                    'lini_usaha' => $line,
                ]);
                continue;
            }

            MasterDeskripsi::create([
                'id_coa' => $account->id_coa,
                'nama_deskripsi' => $name,
                'kategori' => $category,
                'lini_usaha' => $line,
                'urutan' => ++$nextOrder,
            ]);
        }
    }

    private function syncArsAccounts(): void
    {
        $accounts = [
            ['4.130.660', 'Recycle', '4.130.600', 'REVENUE', 'CREDIT'],
            ['4.130.661', 'Jasa ARS', '4.130.660', 'REVENUE', 'CREDIT'],
            ['4.130.662', 'Penjualan ARS', '4.130.660', 'REVENUE', 'CREDIT'],
            ['5.130.631', 'Biaya ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
            ['5.130.632', 'Biaya Material ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
            ['5.130.633', 'Biaya Standarpart ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
            ['5.130.634', 'Biaya Supplies ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
            ['5.130.635', 'Proses Produksi (Subcon) ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
            ['5.130.636', 'Packing/Kemasan ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
            ['5.130.637', 'Biaya Bahan Bakar/Pelumas ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
            ['5.130.638', 'Transport ARS', '5.130.630', 'EXPENSE', 'DEBIT'],
        ];

        foreach ($accounts as [$code, $name, $parentCode, $type, $normalBalance]) {
            $parentId = ChartOfAccount::query()
                ->where('kode_akun', $parentCode)
                ->value('id_coa');

            if (! $parentId) {
                throw new RuntimeException("COA induk {$parentCode} is missing; sync the parent COA before ARS accounts.");
            }

            ChartOfAccount::query()->updateOrCreate(
                ['kode_akun' => $code],
                [
                    'nama_akun' => $name,
                    'id_ortu' => $parentId,
                    'tipe_akun' => $type,
                    'normal_balance' => $normalBalance,
                ]
            );
        }
    }
}
