<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GedungLokasi extends Model
{
    protected $table = 'gedung_lokasi';

    protected $primaryKey = 'id_lokasi';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_lokasi',
        'nama_gedung',
        'lantai_zona',
        'id_kampus',
    ];

    public function kampus(): BelongsTo
    {
        return $this->belongsTo(Kampus::class, 'id_kampus', 'id_kampus');
    }

    public function barangTemuan(): HasMany
    {
        return $this->hasMany(BarangTemuan::class, 'id_lokasi', 'id_lokasi');
    }

    public function pengumumanHilang(): HasMany
    {
        return $this->hasMany(PengumumanHilang::class, 'id_lokasi', 'id_lokasi');
    }
}
