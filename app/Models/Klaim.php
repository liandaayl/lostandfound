<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Klaim extends Model
{
    protected $table = 'klaim';

    protected $primaryKey = 'kode_klaim';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode_klaim',
        'tipe_pengklaim',
        'nama_pengklaim_umum',
        'no_hp_umum',
        'jenis_identitas',
        'nomor_identitas',
        'jawaban_pengklaim',
        'status_klaim',
        'waktu_klaim',
        'id_barang',
        'id_pengguna',
        'id_admin_verifikator',
    ];

    protected function casts(): array
    {
        return [
            'waktu_klaim' => 'datetime',
        ];
    }

    public function barangTemuan(): BelongsTo
    {
        return $this->belongsTo(BarangTemuan::class, 'id_barang', 'id_barang');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function adminVerifikator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin_verifikator', 'id_pengguna');
    }

    public function serahTerima(): HasOne
    {
        return $this->hasOne(SerahTerima::class, 'kode_klaim', 'kode_klaim');
    }
}
