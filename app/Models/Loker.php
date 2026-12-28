<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loker extends Model
{
    protected $table = 'loker';

    protected $primaryKey = 'id_loker';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_loker',
        'kode_loker',
        'status_loker',
        'id_posko',
    ];

    public function posko(): BelongsTo
    {
        return $this->belongsTo(PoskoKeamanan::class, 'id_posko', 'id_posko');
    }

    public function barangTemuan(): HasMany
    {
        return $this->hasMany(BarangTemuan::class, 'id_loker', 'id_loker');
    }
}
