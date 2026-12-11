<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('coa', 'opening_balance')) {
            // The legacy table uses a zero-date default on updated_at.
            DB::statement("SET SESSION sql_mode = REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_DATE', ''), 'NO_ZERO_IN_DATE', '')");
            Schema::table('coa', function (Blueprint $table) {
                $table->decimal('opening_balance', 15, 2)->default(0)->after('normal_balance');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('coa', 'opening_balance')) {
            Schema::table('coa', function (Blueprint $table) {
                $table->dropColumn('opening_balance');
            });
        }
    }
};
