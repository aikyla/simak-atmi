<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('master_deskripsi', 'allocation_section')) {
            Schema::table('master_deskripsi', function (Blueprint $table) {
                $table->string('allocation_section', 20)->nullable()->after('lini_usaha');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('master_deskripsi', 'allocation_section')) {
            Schema::table('master_deskripsi', function (Blueprint $table) {
                $table->dropColumn('allocation_section');
            });
        }
    }
};
