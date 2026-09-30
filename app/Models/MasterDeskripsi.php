<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterDeskripsi extends Model
{
    use HasFactory;

    protected $table = 'master_deskripsi';
    protected $primaryKey = 'id_deskripsi';

    protected $fillable = [
        'id_coa',
        'nama_deskripsi',
        'kategori',
        'urutan',
    ];

    protected static function booted(): void
    {
        static::deleting(function ($deskripsi) {
            return ! $deskripsi->budgets()->exists() && ! $deskripsi->transaksi()->exists();
        });
    }

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class, 'id_coa', 'id_coa');
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class, 'id_deskripsi', 'id_deskripsi');
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'id_deskripsi', 'id_deskripsi');
    }
}
