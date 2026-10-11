<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $primaryKey = 'id_log';

    protected $fillable = [
        'id_user',
        'tipe_aktivitas',
        'deskripsi',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public static function record(string $type, string $description): self
    {
        return static::create([
            'id_user' => Auth::id(),
            'tipe_aktivitas' => $type,
            'deskripsi' => $description,
            'ip_address' => request()->ip(),
        ]);
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->tipe_aktivitas) {
            'create' => 'Tambah',
            'update' => 'Edit',
            'delete' => 'Hapus',
            default => ucfirst($this->tipe_aktivitas ?? ''),
        };
    }

    public function getActionBadgeClassAttribute(): string
    {
        return match ($this->tipe_aktivitas) {
            'create' => 'badge-create',
            'update' => 'badge-update',
            'delete' => 'badge-delete',
            default => 'badge-update',
        };
    }

    public function getActionIconAttribute(): string
    {
        return match ($this->tipe_aktivitas) {
            'create' => 'fa-plus',
            'update' => 'fa-pen',
            'delete' => 'fa-trash',
            default => 'fa-pen',
        };
    }

    public function getDisplayDescriptionAttribute(): string
    {
        $description = (string) $this->deskripsi;

        if (! preg_match(
            '/^Uang (masuk|keluar)\s*•\s*(Kas|Bank)\s*•\s*(.*?)\s*•\s*Rp\s*([\d.,]+)\s*•\s*(\d{2}\/\d{2}\/\d{4})$/u',
            $description,
            $matches
        )) {
            return $description;
        }

        $type = mb_strtolower($matches[1]);
        $fund = mb_strtolower($matches[2]);
        $purpose = trim($matches[3]);
        $amount = $matches[4];
        $date = $matches[5];
        $note = null;

        if (preg_match('/^(.*?)\s+—\s+Catatan:\s*(.+)$/u', $purpose, $detailMatches)) {
            $purpose = trim($detailMatches[1]);
            $note = trim($detailMatches[2]);
        }

        $description = "Membuat transaksi {$fund} uang {$type} sebesar Rp {$amount}";
        if ($purpose !== '') {
            $description .= " untuk {$purpose}";
        }
        if ($note !== null && $note !== '') {
            $description .= " dengan catatan {$note}";
        }

        return "{$description} pada {$date}.";
    }
}
