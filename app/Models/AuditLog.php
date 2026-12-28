<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_log';

    protected $primaryKey = 'id_log';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'jenis_aksi',
        'keterangan_log',
        'waktu_log',
        'id_barang',
        'id_aktor',
    ];

    protected function casts(): array
    {
        return [
            'waktu_log' => 'datetime',
        ];
    }

    public function barangTemuan(): BelongsTo
    {
        return $this->belongsTo(BarangTemuan::class, 'id_barang', 'id_barang');
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_aktor', 'id_pengguna');
    }
}
