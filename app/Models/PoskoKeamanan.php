<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoskoKeamanan extends Model
{
    protected $table = 'posko_keamanan';

    protected $primaryKey = 'id_posko';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_posko',
        'nama_posko',
        'id_kampus',
    ];

    public function kampus(): BelongsTo
    {
        return $this->belongsTo(Kampus::class, 'id_kampus', 'id_kampus');
    }

    public function loker(): HasMany
    {
        return $this->hasMany(Loker::class, 'id_posko', 'id_posko');
    }
}
