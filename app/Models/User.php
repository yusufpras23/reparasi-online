<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Admin',
        'sa' => 'Service Advisor',
        'kepala_bengkel' => 'Kepala Bengkel',
        'staf' => 'Staf / Mekanik',
    ];

    protected $fillable = ['name', 'username', 'email', 'no_hp', 'role', 'aktif', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function bisaKelolaSpk(): bool
    {
        return $this->hasRole('admin', 'sa', 'kepala_bengkel');
    }

    public function bisaAturTarget(): bool
    {
        return $this->hasRole('admin', 'kepala_bengkel');
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
