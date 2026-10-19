<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodLock extends Model
{
    protected $table = 'period_locks';

    protected $primaryKey = 'id_locks';

    protected $fillable = [
        'month',
        'year',
        'is_closed',
        'closed_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'is_closed' => 'boolean',
            'closed_at' => 'datetime',
        ];
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by', 'id_user');
    }
}
