<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->remapRevenueAccount('4.130.650', '4.130.530');
    }

    public function down(): void
    {
        $this->remapRevenueAccount('4.130.530', '4.130.650');
    }

    private function remapRevenueAccount(string $fromCode, string $toCode): void
    {
        if (! Schema::hasTable('master_deskripsi') || ! Schema::hasTable('coa')) {
            return;
        }

        $fromId = DB::table('coa')->where('kode_akun', $fromCode)->value('id_coa');
        $toId = DB::table('coa')->where('kode_akun', $toCode)->value('id_coa');
        if (! $fromId || ! $toId) {
            return;
        }

        DB::table('master_deskripsi')
            ->where('nama_deskripsi', 'Pendapatan Training')
            ->where('kategori', 'CASH_IN')
            ->where('id_coa', $fromId)
            ->where('lini_usaha', 'TRAINING')
            ->update(['id_coa' => $toId]);
    }
};
