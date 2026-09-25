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

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class, 'id_coa', 'id_coa');
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class, 'id_deskripsi', 'id_deskripsi');
    }
}
