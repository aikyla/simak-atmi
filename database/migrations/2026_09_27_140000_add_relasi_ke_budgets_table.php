<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('budgets', 'id_deskripsi')) {
            return;
        }

        Schema::table('budgets', function (Blueprint $table) {
            $table->unique(['id_deskripsi', 'tahun', 'bulan'], 'uniq_anggaran_periode');
        });

        if (! $this->sudahAdaForeignKey('budgets', 'id_deskripsi') && Schema::hasTable('master_deskripsi')) {
            Schema::table('budgets', function (Blueprint $table) {
                $table->foreign('id_deskripsi')
                    ->references('id_deskripsi')
                    ->on('master_deskripsi')
                    ->onDelete('restrict');
            });
        }

        if (! $this->sudahAdaForeignKey('budgets', 'created_by') && Schema::hasTable('users')) {
            Schema::table('budgets', function (Blueprint $table) {
                $table->foreign('created_by')
                    ->references('id_user')
                    ->on('users')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {

        if (! Schema::hasColumn('budgets', 'id_deskripsi')) {
            return;
        }

        try {
            Schema::table('budgets', function (Blueprint $table) {
                $table->dropUnique('uniq_anggaran_periode');
            });
        } catch (QueryException $e) {

        }
    }

    private function sudahAdaForeignKey(string $tabel, string $kolom): bool
    {
        $ada = DB::select(
            'SELECT COUNT(*) AS total FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$tabel, $kolom]
        );

        return ((int) ($ada[0]->total ?? 0)) > 0;
    }
};
