<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transaksi', 'no_ref')) {
            Schema::table('transaksi', function (Blueprint $table) {
                $table->string('no_ref', 100)->nullable()->after('id_transaksi');
                $table->index(['no_ref', 'tgl_transaksi']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transaksi', 'no_ref')) {
            Schema::table('transaksi', function (Blueprint $table) {
                $table->dropIndex(['no_ref', 'tgl_transaksi']);
                $table->dropColumn('no_ref');
            });
        }
    }
};
