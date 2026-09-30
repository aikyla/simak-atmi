<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    use HasFactory;

    protected $table = 'budgets'; 
    
    protected $primaryKey = 'id_budget';

    protected $fillable = [
        'id_deskripsi',
        'tahun',
        'bulan',
        'minggu_1',
        'minggu_2',
        'minggu_3',
        'minggu_4',
        'total_anggaran',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (Budget $budget) {
            $budget->total_anggaran = round(
                (float) $budget->minggu_1
                + (float) $budget->minggu_2
                + (float) $budget->minggu_3
                + (float) $budget->minggu_4,
                2
            );
        });
    }

    public function deskripsi()
    {
        return $this->belongsTo(MasterDeskripsi::class, 'id_deskripsi', 'id_deskripsi');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }
}