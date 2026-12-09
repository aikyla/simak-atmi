<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterDeskripsi extends Model
{
    use HasFactory;

    public const BUSINESS_LINES = [
        'TRAINING' => 'Training',
        'EDUKASI' => 'Edukasi',
        'PRODUKSI' => 'Produksi',
        'ARS' => 'ARS (ATMI Recycle Studio)',
    ];

    public const ALLOCATION_SECTIONS = [
        'OPERASIONAL' => 'Operasional',
        'OVERHEAD' => 'Overhead',
        'INVESTASI' => 'Investasi',
    ];

    public const DEFAULT_BUSINESS_LINE = 'EDUKASI';

    protected $table = 'master_deskripsi';
    protected $primaryKey = 'id_deskripsi';

    protected $fillable = [
        'id_coa',
        'nama_deskripsi',
        'kategori',
        'lini_usaha',
        'allocation_section',
        'urutan',
    ];

    public static function allocationSection(
        ?string $accountCode,
        string $businessLine,
        ?string $allocationSection = null
    ): string
    {
        if (isset(self::ALLOCATION_SECTIONS[$allocationSection])) {
            return $allocationSection;
        }

        if (str_starts_with((string) $accountCode, '1.')) {
            return 'INVESTASI';
        }

        if (in_array($businessLine, ['PRODUKSI', 'ARS'], true)) {
            return 'OPERASIONAL';
        }

        return str_starts_with((string) $accountCode, '6.')
            ? 'OVERHEAD'
            : 'OPERASIONAL';
    }

    public static function uniqueCoaMappings(): array
    {
        return static::query()
            ->whereNotNull('id_coa')
            ->with('coa:id_coa,kode_akun')
            ->get(['id_deskripsi', 'id_coa', 'kategori', 'lini_usaha', 'allocation_section'])
            ->groupBy(fn (self $item) => $item->kategori.':'.$item->id_coa)
            ->filter(fn ($items) => $items->count() === 1)
            ->map(fn ($items) => $items->first())
            ->all();
    }

    public static function uniqueCoaMappingsByAccount(): array
    {
        return static::query()
            ->whereNotNull('id_coa')
            ->with('coa:id_coa,kode_akun')
            ->get(['id_deskripsi', 'id_coa', 'kategori', 'lini_usaha', 'allocation_section'])
            ->groupBy('id_coa')
            ->filter(fn ($items) => $items->count() === 1)
            ->map(fn ($items) => $items->first())
            ->all();
    }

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
