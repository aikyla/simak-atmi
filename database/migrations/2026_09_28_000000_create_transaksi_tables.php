<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $needsTracking = ! Schema::hasTable('transaksi')
            || ! Schema::hasTable('detail_transaksi')
            || ! Schema::hasTable('activity_logs')
            || (Schema::hasTable('transaksi') && ! Schema::hasColumn('transaksi', 'id_deskripsi'));

        if (! $needsTracking) {
            $this->assertExistingTablesAreCompatible();

            return;
        }

        if (! Schema::hasTable('simak_migration_objects')) {
            Schema::create('simak_migration_objects', function (Blueprint $table) {
                $table->string('migration_name');
                $table->string('object_name');
                $table->primary(['migration_name', 'object_name']);
            });
        }

        if (! Schema::hasTable('transaksi')) {
            Schema::create('transaksi', function (Blueprint $table) {
                $table->id('id_transaksi');
                $table->date('tgl_transaksi');
                $table->enum('sumber_dana', ['kas', 'bank']);
                $table->unsignedBigInteger('id_sumber_coa');
                $table->unsignedBigInteger('id_deskripsi')->nullable();
                $table->text('deskripsi');
                $table->unsignedBigInteger('created_by');
                $table->timestamps();
                $table->foreign('id_sumber_coa')->references('id_coa')->on('coa')->restrictOnDelete();
                $table->foreign('id_deskripsi')->references('id_deskripsi')->on('master_deskripsi')->restrictOnDelete();
                $table->foreign('created_by')->references('id_user')->on('users')->restrictOnDelete();
                $table->index(['tgl_transaksi', 'sumber_dana']);
            });
            $this->recordOwnedObject('transaksi');
        } elseif (! Schema::hasColumn('transaksi', 'id_deskripsi')) {
            $this->normalizeInvalidUpdatedAtDefault();

            Schema::table('transaksi', function (Blueprint $table) {
                $table->unsignedBigInteger('id_deskripsi')->nullable();
                $table->foreign('id_deskripsi')->references('id_deskripsi')->on('master_deskripsi')->restrictOnDelete();
            });
            $this->recordOwnedObject('column:transaksi.id_deskripsi');
        }

        if (! Schema::hasTable('detail_transaksi')) {
            Schema::create('detail_transaksi', function (Blueprint $table) {
                $table->id('id_detail');
                $table->unsignedBigInteger('id_transaksi');
                $table->unsignedBigInteger('id_coa');
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('kredit', 15, 2)->default(0);
                $table->foreign('id_transaksi')->references('id_transaksi')->on('transaksi')->cascadeOnDelete();
                $table->foreign('id_coa')->references('id_coa')->on('coa')->restrictOnDelete();
                $table->index(['id_coa', 'id_transaksi']);
            });
            $this->recordOwnedObject('detail_transaksi');
        }

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id('id_log');
                $table->unsignedBigInteger('id_user')->nullable();
                $table->enum('tipe_aktivitas', ['create', 'delete', 'update']);
                $table->text('deskripsi');
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
                $table->foreign('id_user')->references('id_user')->on('users')->nullOnDelete();
                $table->index(['tipe_aktivitas', 'created_at']);
            });
            $this->recordOwnedObject('activity_logs');
        }

        $this->assertExistingTablesAreCompatible();
    }

    public function down(): void
    {
        if (! Schema::hasTable('simak_migration_objects')) {
            return;
        }

        $ownedObjects = DB::table('simak_migration_objects')
            ->where('migration_name', '2026_09_28_000000_create_transaksi_tables')
            ->pluck('object_name');

        foreach (['activity_logs', 'detail_transaksi', 'transaksi'] as $tableName) {
            if ($ownedObjects->contains($tableName)) {
                Schema::dropIfExists($tableName);
            }
        }
        if ($ownedObjects->contains('column:transaksi.id_deskripsi') && Schema::hasColumn('transaksi', 'id_deskripsi')) {
            Schema::table('transaksi', function (Blueprint $table) {
                $table->dropConstrainedForeignId('id_deskripsi');
            });
        }

        DB::table('simak_migration_objects')
            ->where('migration_name', '2026_09_28_000000_create_transaksi_tables')
            ->delete();

        if (DB::table('simak_migration_objects')->doesntExist()) {
            Schema::drop('simak_migration_objects');
        }
    }

    private function recordOwnedObject(string $objectName): void
    {
        DB::table('simak_migration_objects')->insert([
            'migration_name' => '2026_09_28_000000_create_transaksi_tables',
            'object_name' => $objectName,
        ]);
    }

    private function normalizeInvalidUpdatedAtDefault(): void
    {
        if (! Schema::hasColumn('transaksi', 'updated_at')) {
            return;
        }

        $column = DB::selectOne(
            'SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['transaksi', 'updated_at']
        );

        if (trim((string) $column?->COLUMN_DEFAULT, "'") !== '0000-00-00 00:00:00') {
            return;
        }

        DB::statement('ALTER TABLE transaksi MODIFY updated_at TIMESTAMP NULL DEFAULT NULL');
    }

    private function assertExistingTablesAreCompatible(): void
    {
        $requiredColumns = [
            'transaksi' => ['id_transaksi', 'tgl_transaksi', 'sumber_dana', 'id_sumber_coa', 'id_deskripsi', 'deskripsi', 'created_by', 'created_at', 'updated_at'],
            'detail_transaksi' => ['id_detail', 'id_transaksi', 'id_coa', 'debit', 'kredit'],
            'activity_logs' => ['id_log', 'id_user', 'tipe_aktivitas', 'deskripsi', 'ip_address', 'created_at', 'updated_at'],
        ];

        foreach ($requiredColumns as $table => $columns) {
            if (! Schema::hasTable($table) || ! Schema::hasColumns($table, $columns)) {
                throw new RuntimeException("Tabel {$table} tidak memiliki struktur yang diperlukan untuk input transaksi.");
            }
        }
    }
};
