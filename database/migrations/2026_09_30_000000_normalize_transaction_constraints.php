<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const RELATIONSHIPS = [
        ['transaksi', 'id_sumber_coa', 'coa', 'id_coa', 'RESTRICT'],
        ['transaksi', 'created_by', 'users', 'id_user', 'RESTRICT'],
        ['transaksi', 'id_deskripsi', 'master_deskripsi', 'id_deskripsi', 'RESTRICT'],
        ['detail_transaksi', 'id_transaksi', 'transaksi', 'id_transaksi', 'CASCADE'],
        ['detail_transaksi', 'id_coa', 'coa', 'id_coa', 'RESTRICT'],
        ['activity_logs', 'id_user', 'users', 'id_user', 'SET NULL'],
    ];

    public function up(): void
    {
        foreach (['transaksi', 'detail_transaksi', 'activity_logs'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} tidak tersedia; jalankan migration transaksi terlebih dahulu.");
            }
        }

        $this->normalizeFundTypeEnum();

        foreach (self::RELATIONSHIPS as [$table, $column, $parentTable, $parentColumn, $deleteRule]) {
            $this->normalizeForeignKey($table, $column, $parentTable, $parentColumn, $deleteRule);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration normalisasi constraint transaksi tidak dapat dibatalkan dengan aman; constraint ini melindungi integritas data.');
    }

    private function normalizeFundTypeEnum(): void
    {
        $column = DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['transaksi', 'sumber_dana']
        );

        if (! $column || ! preg_match('/^enum\((.*)\)$/i', $column->COLUMN_TYPE, $matches)) {
            throw new RuntimeException('Kolom transaksi.sumber_dana harus berupa ENUM yang berisi kas dan bank.');
        }

        $values = array_map(
            fn ($value) => strtolower(trim($value, " '")),
            str_getcsv($matches[1], ',', "'")
        );
        sort($values);

        if ($values !== ['bank', 'kas']) {
            throw new RuntimeException('Nilai ENUM transaksi.sumber_dana tidak cocok; pastikan nilai lama hanya kas/bank sebelum normalisasi.');
        }

        if (strtolower($column->COLUMN_TYPE) === "enum('kas','bank')") {
            return;
        }

        $nullable = $column->IS_NULLABLE === 'YES';
        $default = $column->COLUMN_DEFAULT === null
            ? null
            : strtolower(trim((string) $column->COLUMN_DEFAULT, "'"));

        if ($default !== null && ! in_array($default, ['kas', 'bank'], true)) {
            throw new RuntimeException('Default transaksi.sumber_dana tidak dikenal; ubah default tersebut secara manual sebelum migration.');
        }

        $definition = "ENUM('kas','bank') ".($nullable ? 'NULL' : 'NOT NULL');
        if ($default !== null) {
            $definition .= " DEFAULT '{$default}'";
        } elseif ($nullable) {
            $definition .= ' DEFAULT NULL';
        }

        DB::statement("ALTER TABLE transaksi MODIFY sumber_dana {$definition}");
    }

    private function normalizeForeignKey(
        string $table,
        string $column,
        string $parentTable,
        string $parentColumn,
        string $deleteRule
    ): void {
        $foreignKeys = DB::select(
            'SELECT k.CONSTRAINT_NAME, r.UPDATE_RULE, r.DELETE_RULE
            FROM information_schema.KEY_COLUMN_USAGE k
            JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                AND r.TABLE_NAME = k.TABLE_NAME
            WHERE k.CONSTRAINT_SCHEMA = DATABASE()
                AND k.TABLE_NAME = ?
                AND k.COLUMN_NAME = ?
                AND k.REFERENCED_TABLE_NAME = ?
                AND k.REFERENCED_COLUMN_NAME = ?',
            [$table, $column, $parentTable, $parentColumn]
        );

        if (
            count($foreignKeys) === 1
            && $foreignKeys[0]->UPDATE_RULE === 'RESTRICT'
            && $foreignKeys[0]->DELETE_RULE === $deleteRule
        ) {
            return;
        }

        foreach ($foreignKeys as $foreignKey) {
            $name = str_replace('`', '``', $foreignKey->CONSTRAINT_NAME);
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
        }

        $constraint = 'fk_'.$table.'_'.$column;
        DB::statement(
            "ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraint}` ".
            "FOREIGN KEY (`{$column}`) REFERENCES `{$parentTable}` (`{$parentColumn}`) ".
            "ON UPDATE RESTRICT ON DELETE {$deleteRule}"
        );
    }
};
