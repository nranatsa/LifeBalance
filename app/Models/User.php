<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['email', 'password', 'role', 'nama_lengkap', 'no_telepon'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function pasien(): HasOne
    {
        return $this->hasOne(Pasien::class, 'user_id');
    }

    public function terapis(): HasOne
    {
        return $this->hasOne(Terapis::class, 'user_id');
    }

    /**
     * URL foto profil untuk semua role.
     * Terapis & pasien memakai foto_profil masing-masing, admin memakai gambar statis.
     */
    public function getAvatarUrlAttribute(): string
    {
        $foto = match ($this->role) {
            'terapis' => $this->terapis?->foto_profil,
            'pasien' => $this->pasien?->foto_profil,
            default => null,
        };

        if ($foto) {
            return asset('storage/'.$foto);
        }

        return $this->isAdmin()
            ? asset('spark/assets/images/avatar-admin.jpg')
            : asset('spark/assets/images/avatar.png');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPasien(): bool
    {
        return $this->role === 'pasien';
    }

    public function isTerapis(): bool
    {
        return $this->role === 'terapis';
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin' => route('admin.dashboard'),
            'terapis' => route('terapis.dashboard'),
            default => route('pasien.dashboard'),
        };
    }
}
