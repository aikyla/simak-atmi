<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_deskripsi', function (Blueprint $table) {
            $table->id('id_deskripsi');
            
            $table->unsignedBigInteger('id_coa')->nullable();
            
            $table->string('nama_deskripsi');
            $table->enum('kategori', ['CASH_IN', 'CASH_OUT']);
            $table->integer('urutan')->default(0);
            $table->timestamps();

            $table->foreign('id_coa')->references('id_coa')->on('coa')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_deskripsi');
    }
};