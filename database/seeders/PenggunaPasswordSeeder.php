<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PenggunaPasswordSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPasswordHash = Hash::make('temukampus123');

        DB::table('pengguna')
            ->where(function ($query) {
                $query->whereNull('password')
                    ->orWhere('password', '');
            })
            ->update(['password' => $defaultPasswordHash]);
    }
}
