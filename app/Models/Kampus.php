<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kampus extends Model
{
    protected $table = 'kampus';

    protected $primaryKey = 'id_kampus';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_kampus',
        'nama_kampus',
        'domain_email',
        'alamat_kota',
        'batas_simpan_hari',
    ];

    public function gedungLokasi(): HasMany
    {
        return $this->hasMany(GedungLokasi::class, 'id_kampus', 'id_kampus');
    }

    public function poskoKeamanan(): HasMany
    {
        return $this->hasMany(PoskoKeamanan::class, 'id_kampus', 'id_kampus');
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'id_kampus', 'id_kampus');
    }

    public function barangTemuan(): HasMany
    {
        return $this->hasMany(BarangTemuan::class, 'id_kampus', 'id_kampus');
    }

    public function pengumumanHilang(): HasMany
    {
        return $this->hasMany(PengumumanHilang::class, 'id_kampus', 'id_kampus');
    }
}
