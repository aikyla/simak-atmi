<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
