<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nama',
        'username',
        'sandi',
        'peran',
    ];

    protected $hidden = [
        'sandi',
        'remember_token',
    ];

    public function getAuthPassword()
    {
        return $this->sandi;
    }

    public function hasRole(string ...$roles): bool
    {
        $role = match ($this->peran) {
            'Staff Finance' => 'Staf',
            'Kepala Bagian' => 'Supervisor',
            default => $this->peran,
        };

        return in_array($role, $roles, true);
    }
}
