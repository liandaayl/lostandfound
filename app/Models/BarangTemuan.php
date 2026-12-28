<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BarangTemuan extends Model
{
    protected $table = 'barang_temuan';

    protected $primaryKey = 'id_barang';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_barang',
        'nama_barang',
        'kategori_barang',
        'deskripsi_publik',
        'foto_publik',
        'foto_asli_admin',
        'pertanyaan_rahasia',
        'jawaban_rahasia',
        'status_barang',
        'waktu_lapor',
        'id_kampus',
        'id_lokasi',
        'id_loker',
        'id_penemu',
    ];

    protected function casts(): array
    {
        return [
            'waktu_lapor' => 'datetime',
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

    public function loker(): BelongsTo
    {
        return $this->belongsTo(Loker::class, 'id_loker', 'id_loker');
    }

    public function penemu(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_penemu', 'id_pengguna');
    }

    public function klaim(): HasMany
    {
        return $this->hasMany(Klaim::class, 'id_barang', 'id_barang');
    }

    public function serahTerima(): HasMany
    {
        return $this->hasMany(SerahTerima::class, 'id_barang', 'id_barang');
    }

    public function auditLog(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'id_barang', 'id_barang');
    }
}
