<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('master_deskripsi', 'lini_usaha')) {
            Schema::table('master_deskripsi', function (Blueprint $table) {
                $table->enum('lini_usaha', ['TRAINING', 'EDUKASI', 'PRODUKSI', 'ARS'])
                    ->default('EDUKASI');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('master_deskripsi', 'lini_usaha')) {
            Schema::table('master_deskripsi', function (Blueprint $table) {
                $table->dropColumn('lini_usaha');
            });
        }
    }
};
