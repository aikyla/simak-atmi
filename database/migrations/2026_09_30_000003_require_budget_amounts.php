<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['minggu_1', 'minggu_2', 'minggu_3', 'minggu_4', 'total_anggaran'];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::COLUMNS as $column) {
            $definition = DB::selectOne(
                'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                ['budgets', $column]
            );
            if ($definition === null || ! preg_match('/^decimal\(\d+,\d+\)$/i', $definition->COLUMN_TYPE)) {
                throw new RuntimeException("Kolom budgets.{$column} harus bertipe DECIMAL sebelum diperketat.");
            }

            if ($definition->IS_NULLABLE !== 'YES') {
                continue;
            }

            $nullCount = DB::table('budgets')->whereNull($column)->count();
            if ($nullCount > 0) {
                throw new RuntimeException(
                    "Tidak dapat mewajibkan budgets.{$column}: ditemukan {$nullCount} baris bernilai NULL."
                );
            }

            $default = $definition->COLUMN_DEFAULT;
            $defaultSql = $default === null || strtoupper((string) $default) === 'NULL'
                ? ''
                : ' DEFAULT '.DB::getPdo()->quote((string) $default);
            DB::statement(
                "ALTER TABLE `budgets` MODIFY `{$column}` {$definition->COLUMN_TYPE} NOT NULL{$defaultSql}"
            );
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration pengamanan nilai anggaran tidak dapat dibatalkan dengan aman.');
    }
};
