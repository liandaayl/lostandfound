<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengumumanHilang extends Model
{
    protected $table = 'pengumuman_hilang';

    protected $primaryKey = 'id_pengumuman';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_pengumuman',
        'nama_barang',
        'kategori_barang',
        'deskripsi_detail',
        'foto_jelas',
        'perkiraan_waktu_hilang',
        'nama_pelapor_umum',
        'kontak_pelapor',
        'status_pengumuman',
        'waktu_posting',
        'id_kampus',
        'id_lokasi',
        'id_pengguna',
    ];

    protected function casts(): array
    {
        return [
            'perkiraan_waktu_hilang' => 'datetime',
            'waktu_posting' => 'datetime',
        ];
    }

    public function kampus(): BelongsTo
    {
        return $this->belongsTo(Kampus::class, 'id_kampus', 'id_kampus');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(GedungLokasi::class, 'id_lokasi', 'id_lokasi');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
