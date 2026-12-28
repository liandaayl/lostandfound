<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class IdGeneratorService
{
    private const CONFIG = [
        'kampus' => ['column' => 'id_kampus', 'prefix' => 'KMP', 'pad' => 3],
        'posko_keamanan' => ['column' => 'id_posko', 'prefix' => 'PSK', 'pad' => 5],
        'gedung_lokasi' => ['column' => 'id_lokasi', 'prefix' => 'LKS', 'pad' => 5],
        'loker' => ['column' => 'id_loker', 'prefix' => 'LKR', 'pad' => 5],
        'pengguna' => ['column' => 'id_pengguna', 'prefix' => 'USR', 'pad' => 7],
        'barang_temuan' => ['column' => 'id_barang', 'prefix' => 'BRG', 'pad' => 7],
        'pengumuman_hilang' => ['column' => 'id_pengumuman', 'prefix' => 'PNG', 'pad' => 7],
        'klaim' => ['column' => 'kode_klaim', 'prefix' => 'KLM', 'pad' => 9],
        'serah_terima' => ['column' => 'id_serah_terima', 'prefix' => 'SRH', 'pad' => 9],
    ];

    public function generate(string $table): string
    {
        if (! isset(self::CONFIG[$table])) {
            throw new \InvalidArgumentException("Tabel tidak dikenali untuk generator ID: {$table}");
        }

        $cfg = self::CONFIG[$table];

        $generator = function () use ($table, $cfg): string {
            $offset = strlen($cfg['prefix']) + 1;
            $row = DB::table($table)
                ->selectRaw("MAX(CAST(SUBSTRING({$cfg['column']}, ?) AS UNSIGNED)) AS max_num", [$offset])
                ->lockForUpdate()
                ->first();

            $next = ((int) ($row->max_num ?? 0)) + 1;

            return $cfg['prefix'].str_pad((string) $next, $cfg['pad'], '0', STR_PAD_LEFT);
        };

        if (DB::transactionLevel() > 0) {
            return $generator();
        }

        return DB::transaction($generator);
    }
}
