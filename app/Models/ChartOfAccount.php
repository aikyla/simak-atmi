<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChartOfAccount extends Model
{
    use HasFactory;

    protected $table = 'coa';
    protected $primaryKey = 'id_coa';

    protected $fillable = [
        'kode_akun',
        'nama_akun',
        'id_ortu',
        'tipe_akun',
        'normal_balance',
    ];

    // Relasi ke Akun Induk
    public function parent()
    {
        return $this->belongsTo(ChartOfAccount::class, 'id_ortu', 'id_coa');
    }

    // Relasi ke Sub-Akun (Anak)
    public function children()
    {
        return $this->hasMany(ChartOfAccount::class, 'id_ortu', 'id_coa');
    }
}