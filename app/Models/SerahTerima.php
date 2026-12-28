<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerahTerima extends Model
{
    protected $table = 'serah_terima';

    protected $primaryKey = 'id_serah_terima';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_serah_terima',
        'tahap_serah_terima',
        'waktu_serah_terima',
        'foto_bukti',
        'catatan_berita_acara',
        'id_barang',
        'id_admin',
        'kode_klaim',
    ];

    protected function casts(): array
    {
        return [
            'waktu_serah_terima' => 'datetime',
        ];
    }

    public function barangTemuan(): BelongsTo
    {
        return $this->belongsTo(BarangTemuan::class, 'id_barang', 'id_barang');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }

    public function klaim(): BelongsTo
    {
        return $this->belongsTo(Klaim::class, 'kode_klaim', 'kode_klaim');
    }
}
