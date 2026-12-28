<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'nama_lengkap',
        'email',
        'password',
        'remember_token',
        'nim_nip',
        'no_hp',
        'role',
        'id_kampus',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function kampus()
    {
        return $this->belongsTo(Kampus::class, 'id_kampus', 'id_kampus');
    }

    public function barangTemuan(): HasMany
    {
        return $this->hasMany(BarangTemuan::class, 'id_penemu', 'id_pengguna');
    }

    public function klaim(): HasMany
    {
        return $this->hasMany(Klaim::class, 'id_pengguna', 'id_pengguna');
    }

    public function pengumumanHilang(): HasMany
    {
        return $this->hasMany(PengumumanHilang::class, 'id_pengguna', 'id_pengguna');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'SuperAdmin';
    }

    public function isAdminKampus(): bool
    {
        return $this->role === 'AdminKampus';
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'Mahasiswa';
    }
}
