<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id('id_budget');

            $table->unsignedBigInteger('id_deskripsi');

            $table->string('tahun', 4);
            $table->tinyInteger('bulan'); // 1-12
            $table->decimal('minggu_1', 15, 2)->default(0);
            $table->decimal('minggu_2', 15, 2)->default(0);
            $table->decimal('minggu_3', 15, 2)->default(0);
            $table->decimal('minggu_4', 15, 2)->default(0);
            $table->decimal('total_anggaran', 15, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();


        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};