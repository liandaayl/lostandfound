<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengguna', 'password')) {
            DB::statement('ALTER TABLE pengguna ADD COLUMN password VARCHAR(255) NOT NULL AFTER email');
        }

        if (! Schema::hasColumn('pengguna', 'remember_token')) {
            DB::statement('ALTER TABLE pengguna ADD COLUMN remember_token VARCHAR(100) NULL AFTER password');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengguna', 'remember_token')) {
            DB::statement('ALTER TABLE pengguna DROP COLUMN remember_token');
        }

        if (Schema::hasColumn('pengguna', 'password')) {
            DB::statement('ALTER TABLE pengguna DROP COLUMN password');
        }
    }
};
