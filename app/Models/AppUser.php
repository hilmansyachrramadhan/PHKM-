<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class AppUser extends Authenticatable
{
    use Notifiable;

    protected $connection = 'mysql_eksternal';
    protected $table = 'app_users';

    protected $fillable = [
        'nip',
        'nama',
        'role',
        'password',
        'id_satker',
        'level_satker',
        'access_all',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'access_all' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function satker(): BelongsTo
    {
        return $this->belongsTo(Satker::class, 'id_satker', 'IdSatker');
    }

    public function satkerLabel(): string
    {
        if ($this->id_satker === null && $this->access_all) {
            return 'Semua Satuan Kerja';
        }

        return $this->satker?->NamaSatker ?? ($this->id_satker ? 'ID Satker: ' . $this->id_satker : '-');
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'superadmin' => 'Superadmin',
            'staff_admin' => 'Staff Admin',
            default => ucfirst(str_replace('_', ' ', (string) $this->role)),
        };
    }
}
