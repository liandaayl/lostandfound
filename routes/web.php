<?php

use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GedungController as AdminGedungController;
use App\Http\Controllers\Admin\KlaimController as AdminKlaimController;
use App\Http\Controllers\Admin\LokerController as AdminLokerController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\PengumumanUmumController as AdminPengumumanUmumController;
use App\Http\Controllers\Admin\PoskoController as AdminPoskoController;
use App\Http\Controllers\Admin\RetensiController as AdminRetensiController;
use App\Http\Controllers\Admin\SerahTerimaController as AdminSerahTerimaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KlaimController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SuperAdmin\AdminKampusController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\KampusController;
use App\Http\Controllers\TemuanController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Portal Publik (Tanpa Login)
Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/kampus/{id_kampus}', [PublicController::class, 'showKampus'])->name('kampus.show');
Route::get('/barang/{id_barang}', [PublicController::class, 'detailBarang'])->name('barang.detail');
Route::get('/api/kampus/{id_kampus}/lokasi', [PublicController::class, 'getLokasiByKampus'])->name('api.kampus.lokasi');
Route::get('/media-publik/{path}', function (string $path) {
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    if (str_contains($clean, '..') || (! str_starts_with($clean, 'temuan_publik/') && ! str_starts_with($clean, 'pengumuman_hilang/'))) {
        abort(403);
    }
    if (! Storage::disk('public')->exists($clean)) {
        abort(404);
    }

    return response()->file(Storage::disk('public')->path($clean));
})->where('path', '.*')->name('media.publik');

// Autentikasi
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Mahasiswa (Login Awal / Login Saat Klaim)
Route::middleware(['auth', 'role:Mahasiswa'])->group(function (): void {
    Route::get('/aktivitas-saya', [MahasiswaController::class, 'aktivitas'])->name('mahasiswa.aktivitas');

    Route::get('/lapor-temuan', [TemuanController::class, 'create'])->name('temuan.create');
    Route::post('/lapor-temuan', [TemuanController::class, 'store'])->name('temuan.store');
    Route::get('/lapor-temuan/instruksi/{id_barang}', [TemuanController::class, 'instruksi'])->name('temuan.instruksi');

    Route::get('/lapor-hilang', [PengumumanController::class, 'create'])->name('pengumuman.create');
    Route::post('/lapor-hilang', [PengumumanController::class, 'store'])->name('pengumuman.store');
    Route::patch('/lapor-hilang/{id}/selesai', [PengumumanController::class, 'markFound'])->name('pengumuman.selesai');

    Route::get('/barang/{id_barang}/klaim', [KlaimController::class, 'create'])->name('klaim.create');
    Route::post('/barang/{id_barang}/klaim', [KlaimController::class, 'store'])->name('klaim.store');
});

// Dashboard Admin Kampus (Operasional Posko)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:AdminKampus'])->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::prefix('master')->name('master.')->group(function (): void {
        Route::resource('gedung', AdminGedungController::class)->except(['show', 'create', 'edit']);
        Route::resource('posko', AdminPoskoController::class)->except(['show', 'create', 'edit']);
        Route::resource('loker', AdminLokerController::class)->except(['show', 'create', 'edit']);
    });

    Route::get('/serah-terima/tahap-1', [AdminSerahTerimaController::class, 'indexTahap1'])->name('serah-terima.tahap1');
    Route::post('/serah-terima/tahap-1', [AdminSerahTerimaController::class, 'storeTahap1'])->name('serah-terima.tahap1.store');
    Route::post('/serah-terima/tahap-2', [AdminSerahTerimaController::class, 'storeTahap2'])->name('serah-terima.tahap2.store');

    Route::get('/klaim', [AdminKlaimController::class, 'index'])->name('klaim.index');
    Route::get('/klaim/manual', [AdminKlaimController::class, 'createManual'])->name('klaim.manual');
    Route::post('/klaim/manual', [AdminKlaimController::class, 'storeManual'])->name('klaim.manual.store');
    Route::patch('/klaim/{kode}/status', [AdminKlaimController::class, 'updateStatus'])->name('klaim.update-status');

    Route::get('/pengumuman-umum', [AdminPengumumanUmumController::class, 'create'])->name('pengumuman-umum.create');
    Route::post('/pengumuman-umum', [AdminPengumumanUmumController::class, 'store'])->name('pengumuman-umum.store');
    Route::patch('/pengumuman-umum/{id}/selesai', [AdminPengumumanUmumController::class, 'markFound'])->name('pengumuman-umum.selesai');

    Route::get('/retensi', [AdminRetensiController::class, 'index'])->name('retensi.index');
    Route::patch('/retensi', [AdminRetensiController::class, 'prosesRetensi'])->name('retensi.proses');

    Route::get('/audit-log', [AdminAuditLogController::class, 'index'])->name('audit-log.index');

    Route::get('/media/foto-asli/{id_barang}', [AdminMediaController::class, 'showFotoAsli'])->name('media.foto-asli');
    Route::get('/media/serah-terima/{id_serah_terima}', [AdminMediaController::class, 'showSerahTerimaBukti'])->name('media.serah-terima');
});

// Dashboard Super Admin
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'role:SuperAdmin'])->group(function (): void {
    Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::resource('kampus', KampusController::class)->except(['show', 'create', 'edit']);
    Route::resource('admin-kampus', AdminKampusController::class)->except(['show', 'create', 'edit']);
});
