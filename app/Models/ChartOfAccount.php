<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'opening_balance',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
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

    public function scopeCashSources(Builder $query): Builder
    {
        return $query
            ->whereNotNull('id_ortu')
            ->whereHas('parent', fn (Builder $parent) => $parent->whereIn('kode_akun', ['1.110.100', '1.110.200']))
            ->whereDoesntHave('children');
    }

    public function scopeBankSources(Builder $query): Builder
    {
        return $query
            ->whereNotNull('id_ortu')
            ->whereHas('parent', fn (Builder $parent) => $parent->where('kode_akun', '1.120.200'))
            ->where('kode_akun', '!=', '1.120.250')
            ->whereDoesntHave('children');
    }

    public function getAccountingNormalBalanceAttribute(): string
    {
        return match (substr((string) $this->kode_akun, 0, 1)) {
            '2', '3', '4' => 'CREDIT',
            '1', '5', '6', '7', '8', '9' => 'DEBIT',
            default => strtoupper(trim((string) $this->normal_balance)) === 'CREDIT' ? 'CREDIT' : 'DEBIT',
        };
    }
}
