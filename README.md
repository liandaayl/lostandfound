# LostFound Campus

Aplikasi web dan REST API terintegrasi multi-kampus untuk pelaporan barang temuan, papan pengumuman barang hilang, verifikasi kepemilikan rahasia, serta pengelolaan posko dan loker keamanan kampus.

## Fitur Utama

- **Portal Publik**: Pencarian barang temuan di posko, papan pengumuman barang hilang, statistik kategori, dan detail barang dengan foto tersamarkan.
- **Pelapor / Mahasiswa**: Daftar & masuk akun berbasis domain kampus, lapor barang temuan (foto asli privat untuk admin, foto publik otomatis diblur kuat di server), pasang pengumuman kehilangan, pengajuan klaim rahasia (termasuk lintas kampus), dan pantau aktivitas saya.
- **Admin Kampus (Posko)**: Dashboard kondisi posko & loker, Serah Terima Tahap 1 & Tahap 2, verifikasi klaim rahasia beserta foto asli privat, input klaim non-mahasiswa (KTP/SIM), pengelolaan laporan barang hilang mahasiswa & tamu, penanganan retensi dokumen sensitif, audit log, serta master data gedung/lokasi, posko, dan loker.
- **Super Admin**: Statistik aktivitas jaringan, manajemen kampus mitra beserta integrasi **API Wilayah Indonesia** (`emsifa.com`), dan manajemen akun admin kampus.
- **REST API**: Endpoint publik, Bearer token auth (`api_tokens`), mahasiswa, admin posko, superadmin, dan integrasi API Wilayah Indonesia (koleksi Postman tersedia di `postman/LostFound_Campus.postman_collection.json`).

## Kebutuhan Sistem

- **PHP >= 8.3** dengan ekstensi `gd`, `mbstring`, `openssl`, `pdo_mysql`, `curl`, `fileinfo`
- **Composer**
- **MySQL 8.0+** (atau MariaDB yang kompatibel)
- **Node.js & npm** (untuk build aset Tailwind/Vite)

## Cara Menjalankan Setelah Clone dari GitHub

1. **Clone repository & masuk ke folder proyek**
   ```bash
   git clone <url-repo-anda> lostandfound
   cd lostandfound
   ```

2. **Install dependensi PHP dan JavaScript**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Siapkan file `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi MySQL di `.env` (`DB_DATABASE=db_temukampus`, `DB_USERNAME=root`, `DB_PASSWORD=`).

4. **Siapkan Database (`db_temukampus`)**
   - Buat database MySQL bernama `db_temukampus`.
   - Import file `db_temukampus.sql` ke database tersebut (via phpMyAdmin, Laragon Database, atau MySQL CLI).
   - Jalankan migrasi tambahan (seperti tabel `api_tokens`):
     ```bash
     php artisan migrate
     ```

5. **Buat symlink penyimpanan publik & bersihkan cache**
   ```bash
   php artisan storage:link
   php artisan view:clear
   ```

6. **Jalankan aplikasi**
   ```bash
   php artisan serve
   ```
   Atau gunakan Virtual Host Laragon (misalnya `http://lostandfound.test`).

> **Catatan PHP pada Windows/Laragon:** Jika terminal memakai PHP `< 8.3`, arahkan `$env:PATH` sementara ke folder PHP 8.3 Laragon sebelum menjalankan perintah `composer` atau `php artisan`.
