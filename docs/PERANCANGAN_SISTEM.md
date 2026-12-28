# Dokumen Perancangan Sistem & Arsitektur Teknis
## TemuKampus — Sistem Informasi Manajemen *Lost and Found* Multi-Kampus Terintegrasi

Dokumen ini merupakan cetak biru teknis (*Technical Design Document*) yang menerjemahkan PRD v2.1 dan skema basis data `db_temukampus` ke dalam arsitektur aplikasi **Laravel 12 (PHP 8.2/8.3)** + **Blade + Tailwind CSS + Alpine.js** + **MySQL 8.4**.

---

## 1. Arsitektur Sistem & Prinsip Desain

```
+-----------------------------------------------------------------------+
|                       PRESENTATION LAYER (Frontend)                   |
|  Blade Views + Tailwind CSS + Alpine.js (Plus Jakarta Sans & Inter)   |
|  - Portal Publik (Guest)   - Portal Mahasiswa   - Dashboard Admin     |
|  - Dashboard SuperAdmin                                               |
+-----------------------------------+-----------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|                     HTTP / SECURITY LAYER (Laravel)                   |
|  Middleware: web, guest, auth, role:SuperAdmin|AdminKampus|Mahasiswa  |
|  Private Media Streaming: Admin\MediaController (foto_asli_admin,     |
|                           serah_terima foto_bukti)                    |
+-----------------------------------+-----------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|                    APPLICATION / SERVICE LAYER                        |
|  - IdGeneratorService (lockForUpdate PK generator)                    |
|  - ImagePrivacyService (Intervention Image GD blur(35) + dual storage)|
|  - DbExceptionTranslator (SQLSTATE 45000 & MySQL Error 3819 -> Toast) |
+-----------------------------------+-----------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|                   PERSISTENCE LAYER (db_temukampus)                   |
|  10 Tabel Inti | 3 Views | 3 Procedures | 3 Functions | 5 Triggers    |
|  9 Check Constraints (termasuk Opsi 2 chk_bt_retensi_dokumen)         |
+-----------------------------------------------------------------------+
```

### Prinsip Isolasi & Keamanan Data
1. **Tanpa Tabel Tambahan Laravel di `db_temukampus`:** `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, dan migrasi hanya menambahkan kolom `password` serta `remember_token` pada tabel `pengguna` agar `db_temukampus` tetap murni berisi 10 tabel inti.
2. **Privasi Foto Server-Side (`ImagePrivacyService`):**
   - **Foto Asli Temuan** disimpan pada disk `local` (`storage/app/private/temuan_asli/...`) dan **tidak pernah** diekspos ke `public/storage`. Akses hanya melalui `GET /admin/media/foto-asli/{id_barang}` yang memvalidasi `role === 'AdminKampus'` serta kesesuaian `id_kampus`.
   - **Foto Publik Temuan** diproses dengan `Intervention\Image` (driver GD) menggunakan efek `blur(35)` dan disimpan di disk `public` (`storage/app/public/temuan_publik/...`).
   - **Foto Pengumuman Hilang** disimpan jelas di disk `public` (`storage/app/public/pengumuman_hilang/...`).
   - **Foto Bukti Serah Terima** disimpan privat di `storage/app/private/serah_terima/...` dan diakses via endpoint admin terproteksi (`GET /admin/media/serah-terima/{id_serah_terima}`).
3. **Pertahanan Berlapis (Defense-in-Depth):**
   - Validasi di Form Request / Controller + Proteksi Middleware RBAC + Proteksi Constraint/Trigger MySQL (`SQLSTATE 45000` & Error `3819`).

---

## 2. Pemetaan Skema Basis Data (`db_temukampus`)

### A. 10 Tabel Inti & Format Primary Key

| No | Tabel | Primary Key | Format ID (`IdGeneratorService`) | Relasi Utama |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `kampus` | `id_kampus` (`CHAR(6)`) | `KMP` + 3 digit (`KMP001`) | Induk multi-tenant kampus |
| 2 | `gedung_lokasi` | `id_lokasi` (`CHAR(8)`) | `LKS` + 5 digit (`LKS00001`) | `id_kampus -> kampus` |
| 3 | `posko_keamanan` | `id_posko` (`CHAR(8)`) | `PSK` + 5 digit (`PSK00001`) | `id_kampus -> kampus` |
| 4 | `loker` | `id_loker` (`CHAR(8)`) | `LKR` + 5 digit (`LKR00001`) | `id_posko -> posko_keamanan` |
| 5 | `pengguna` | `id_pengguna` (`CHAR(10)`) | `USR` + 7 digit (`USR0000001`) | `id_kampus -> kampus` (nullable untuk `SuperAdmin`) |
| 6 | `barang_temuan` | `id_barang` (`CHAR(10)`) | `BRG` + 7 digit (`BRG0000001`) | `id_kampus`, `id_lokasi`, `id_loker`, `id_penemu` |
| 7 | `pengumuman_hilang` | `id_pengumuman` (`CHAR(10)`) | `PNG` + 7 digit (`PNG0000001`) | `id_kampus`, `id_lokasi`, `id_pengguna` (nullable untuk umum) |
| 8 | `klaim` | `kode_klaim` (`CHAR(12)`) | `KLM` + 9 digit (`KLM000000001`) | `id_barang`, `id_pengguna` (nullable), `id_admin_verifikator` |
| 9 | `serah_terima` | `id_serah_terima` (`CHAR(12)`) | `SRH` + 9 digit (`SRH000000001`) | `id_barang`, `id_admin`, `kode_klaim` (nullable) |
| 10 | `audit_log` | `id_log` (`BIGINT UNSIGNED`) | `AUTO_INCREMENT` | `id_barang`, `id_aktor` (nullable) |

### B. 9 Check Constraints Aktif di MySQL 8.4
1. `chk_kampus_batas_simpan`: `batas_simpan_hari BETWEEN 7 AND 365`
2. `chk_pengguna_role_kampus`: `SuperAdmin` wajib `id_kampus IS NULL`; `AdminKampus` & `Mahasiswa` wajib `id_kampus IS NOT NULL`
3. `chk_klaim_tipe_pengklaim`: `MAHASISWA` wajib `id_pengguna IS NOT NULL` & data umum `NULL`; `UMUM` wajib `id_pengguna IS NULL`, nama & HP umum terisi, `id_admin_verifikator` terisi, `jenis_identitas IN ('KTP', 'SIM')`
4. `chk_klaim_verifikator`: `status_klaim = 'Menunggu Verifikasi'` atau `id_admin_verifikator IS NOT NULL`
5. `chk_st_tahap_klaim`: `PENITIPAN_KE_POSKO` wajib `kode_klaim IS NULL`; `PENGAMBILAN_DARI_POSKO` wajib `kode_klaim IS NOT NULL`
6. `chk_bt_loker_wajib`: `status_barang = 'Menunggu Titip'` atau `id_loker IS NOT NULL`
7. `chk_bt_retensi_dokumen` *(Opsi 2)*: Kategori `'Dokumen & Identitas'` dan `'Dompet & Kartu'` dilarang berstatus `'Dihibahkan'` atau `'Dimusnahkan'` (MySQL Error `3819`)
8. `chk_ph_pelapor`: `id_pengguna IS NOT NULL` (`nama_pelapor_umum IS NULL`) atau sebaliknya untuk tamu umum
9. `chk_ph_waktu`: `perkiraan_waktu_hilang <= waktu_posting`

---

## 3. Struktur Direktori Laravel (`app/` & `resources/`)

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── PublicController.php
│   │   ├── AuthController.php
│   │   ├── MahasiswaController.php
│   │   ├── TemuanController.php
│   │   ├── PengumumanController.php
│   │   ├── KlaimController.php
│   │   ├── Admin/
│   │   │   ├── DashboardController.php
│   │   │   ├── GedungController.php
│   │   │   ├── PoskoController.php
│   │   │   ├── LokerController.php
│   │   │   ├── SerahTerimaController.php
│   │   │   ├── KlaimController.php
│   │   │   ├── PengumumanUmumController.php
│   │   │   ├── RetensiController.php
│   │   │   ├── AuditLogController.php
│   │   │   └── MediaController.php
│   │   └── SuperAdmin/
│   │       ├── DashboardController.php
│   │       ├── KampusController.php
│   │       └── AdminKampusController.php
│   └── Middleware/
│       └── RoleMiddleware.php
├── Models/
│   ├── AuditLog.php
│   ├── BarangTemuan.php
│   ├── GedungLokasi.php
│   ├── Kampus.php
│   ├── Klaim.php
│   ├── Loker.php
│   ├── Pengguna.php (extends Authenticatable)
│   ├── PengumumanHilang.php
│   ├── PoskoKeamanan.php
│   └── SerahTerima.php
├── Services/
│   ├── DbExceptionTranslator.php
│   ├── IdGeneratorService.php
│   └── ImagePrivacyService.php
└── Support/
    └── DomainKategori.php
```

---

## 4. Matriks Alur Utama & Integrasi Stored Object DB

1. **Pencarian Portal Publik (`PublicController@showKampus`):**
   - Memanggil `CALL sp_cari_barang_kampus(?, ?)` (menggunakan `v_katalog_temuan_publik` + `fn_sisa_hari_retensi`).
   - Tab Pengumuman Hilang membaca `v_papan_pengumuman_hilang` dengan filter kata kunci dan `kategori_barang`.
2. **Registrasi Mahasiswa (`AuthController@register`):**
   - Mencocokkan domain email setelah `@` dengan akhiran `kampus.domain_email` (mengakomodasi subdomain seperti `students.amikom.ac.id` -> `amikom.ac.id` atau `mail.ugm.ac.id` -> `ugm.ac.id` dengan validasi batas domain `.` agar aman dari spoof domain seperti `evil-ugm.ac.id`).
3. **Pelaporan Temuan (`TemuanController@store`):**
   - Membutuhkan login (`auth`, `role:Mahasiswa`).
   - Menyimpan foto asli privat & versi blur (`blur(35)`) publik, lalu insert `barang_temuan` dengan status `'Menunggu Titip'` (`id_loker = NULL`).
4. **Serah Terima Tahap 1 (`Admin\SerahTerimaController@storeTahap1`):**
   - Memanggil `CALL sp_terima_titipan_posko(?, ?, ?, ?, ?, ?)`.
   - Trigger `trg_before_insert_serah_terima` memvalidasi kesesuaian kampus admin; `trg_after_insert_serah_terima` mengubah status barang menjadi `'Tersedia di Posko'`, loker menjadi `'Terisi'`, dan mencatat `SERAH_TERIMA_TAHAP_1` ke `audit_log`.
5. **Klaim Rahasia Mahasiswa (`KlaimController@store`) & Non-Mahasiswa (`Admin\KlaimController@storeManual`):**
   - Mahasiswa login tepat saat klik **"Ajukan Klaim"** (`redirect()->intended()`), mengisi jawaban rahasia dan nomor KTM.
   - Non-Mahasiswa didaftarkan oleh Admin Kampus via `CALL sp_input_klaim_non_mahasiswa(...)` (`KTP`/`SIM`).
   - Trigger `trg_after_insert_klaim` mengubah status barang menjadi `'Dalam Klaim'` dan mencatat `PENGAJUAN_KLAIM` ke `audit_log`.
6. **Verifikasi Klaim & Serah Terima Tahap 2 (`Admin\KlaimController` & `Admin\SerahTerimaController`):**
   - Daftar klaim membaca `v_monitoring_klaim_admin` (difilter berdasarkan `nama_kampus` milik Admin pada kolom `kampus_lokasi_barang`) disertai `fn_cek_lintas_kampus(kode_klaim)`.
   - Setujui / Tolak memicu `trg_after_update_klaim`.
   - Pengambilan dari Posko menyisipkan baris `'PENGAMBILAN_DARI_POSKO'` ke `serah_terima` sehingga trigger mengubah status barang menjadi `'Selesai'`, mengosongkan loker (`'Kosong'`), dan mencatat `SERAH_TERIMA_TAHAP_2`.
7. **Penanganan Retensi Opsi 2 (`Admin\RetensiController@prosesRetensi`):**
   - Menampilkan barang dengan `fn_sisa_hari_retensi(id_barang) <= 0` yang masih aktif (`'Tersedia di Posko'` / `'Menunggu Titip'` — catatan: barang `'Menunggu Titip'` belum memiliki loker sehingga `chk_bt_loker_wajib` mensyaratkan barang di posko sudah punya loker; oleh karena itu retensi loker ditujukan untuk barang berstatus `'Tersedia di Posko'`).
   - Kategori sensitif (`Dokumen & Identitas`, `Dompet & Kartu`) hanya diperbolehkan memilih `Diserahkan ke Instansi` atau `Diarsipkan`, dijaga oleh UI dinamis, validasi backend, dan constraint `chk_bt_retensi_dokumen` (MySQL Error `3819`).
   - Trigger `trg_after_update_retensi_barang` otomatis mengosongkan loker dan mencatat `RETENSI_BARANG` ke `audit_log`.
