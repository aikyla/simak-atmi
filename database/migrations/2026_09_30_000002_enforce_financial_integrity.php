<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REQUIRED_COLUMNS = [
        ['transaksi', 'tgl_transaksi'],
        ['transaksi', 'sumber_dana'],
        ['transaksi', 'id_sumber_coa'],
        ['transaksi', 'deskripsi'],
        ['transaksi', 'created_by'],
        ['budgets', 'minggu_1'],
        ['budgets', 'minggu_2'],
        ['budgets', 'minggu_3'],
        ['budgets', 'minggu_4'],
        ['budgets', 'total_anggaran'],
        ['detail_transaksi', 'id_transaksi'],
        ['detail_transaksi', 'id_coa'],
        ['detail_transaksi', 'debit'],
        ['detail_transaksi', 'kredit'],
    ];

    private const RELATIONSHIPS = [
        ['budgets', 'id_deskripsi', 'master_deskripsi', 'id_deskripsi', 'RESTRICT'],
        ['transaksi', 'id_deskripsi', 'master_deskripsi', 'id_deskripsi', 'RESTRICT'],
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $this->requireNonNullColumns();

        foreach (self::RELATIONSHIPS as [$table, $column, $parentTable, $parentColumn, $deleteRule]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $this->normalizeForeignKey($table, $column, $parentTable, $parentColumn, $deleteRule);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration perlindungan data keuangan tidak dapat dibatalkan dengan aman.');
    }

    private function requireNonNullColumns(): void
    {
        foreach (self::REQUIRED_COLUMNS as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                throw new RuntimeException("Kolom wajib {$table}.{$column} tidak tersedia.");
            }

            $definition = DB::selectOne(
                'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$table, $column]
            );
            if ($definition === null) {
                throw new RuntimeException("Metadata kolom {$table}.{$column} tidak tersedia.");
            }

            $type = strtolower($definition->COLUMN_TYPE);
            if (! $this->isSafeColumnType($type)) {
                throw new RuntimeException("Tipe kolom {$table}.{$column} tidak didukung untuk normalisasi otomatis.");
            }

            $hasDefault = $definition->COLUMN_DEFAULT !== null
                && strtoupper((string) $definition->COLUMN_DEFAULT) !== 'NULL';
            $needsDefault = $table === 'detail_transaksi' && in_array($column, ['debit', 'kredit'], true)
                && ! $hasDefault;
            if ($definition->IS_NULLABLE !== 'YES' && ! $needsDefault) {
                continue;
            }

            $nullCount = DB::table($table)->whereNull($column)->count();
            if ($nullCount > 0 && $definition->IS_NULLABLE === 'YES') {
                throw new RuntimeException(
                    "Tidak dapat mewajibkan {$table}.{$column}: ditemukan {$nullCount} baris bernilai NULL. Perbaiki data tersebut terlebih dahulu."
                );
            }

            $default = '';
            if ($table === 'detail_transaksi' && in_array($column, ['debit', 'kredit'], true)) {
                $default = ' DEFAULT 0';
            } elseif ($hasDefault) {
                $default = ' DEFAULT '.DB::getPdo()->quote((string) $definition->COLUMN_DEFAULT);
            }

            DB::statement(
                "ALTER TABLE `{$table}` MODIFY `{$column}` {$type} NOT NULL{$default}"
            );
        }
    }

    private function isSafeColumnType(string $type): bool
    {
        return preg_match('/^(?:tinyint|smallint|mediumint|int|bigint)(?:\(\d+\))?(?: unsigned)?$/', $type) === 1
            || preg_match('/^decimal\(\d+,\d+\)$/', $type) === 1
            || in_array($type, ['date', 'datetime', 'timestamp', 'text', "enum('kas','bank')"], true);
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
