<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'no_ref',
        'tgl_transaksi',
        'sumber_dana',
        'id_sumber_coa',
        'id_deskripsi',
        'deskripsi',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['tgl_transaksi' => 'date'];
    }

    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'id_sumber_coa', 'id_coa');
    }

    public function budgetItem(): BelongsTo
    {
        return $this->belongsTo(MasterDeskripsi::class, 'id_deskripsi', 'id_deskripsi');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }
}
