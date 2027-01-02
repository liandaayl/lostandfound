<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MahasiswaController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\SuperAdminController;
use Illuminate\Support\Facades\Route;

// 1. Endpoint Publik (Tanpa Token)
Route::get('/kategori', [PublicController::class, 'kategori']);
Route::get('/wilayah/provinces', [PublicController::class, 'wilayahProvinces']);
Route::get('/wilayah/regencies/{province_id}', [PublicController::class, 'wilayahRegencies']);
Route::get('/kampus', [PublicController::class, 'kampus']);
Route::get('/kampus/{id_kampus}/lokasi', [PublicController::class, 'lokasiByKampus'])
    ->name('api.kampus.lokasi');
Route::get('/barang-temuan', [PublicController::class, 'barangTemuan']);
Route::get('/barang-temuan/{id_barang}', [PublicController::class, 'detailBarang']);
Route::get('/pengumuman-hilang', [PublicController::class, 'pengumumanHilang']);

// 2. Autentikasi API (Bearer Token)
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('api.auth')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// 3. Mahasiswa
Route::middleware(['api.auth', 'role:Mahasiswa'])->group(function (): void {
    Route::get('/aktivitas-saya', [MahasiswaController::class, 'aktivitas']);
    Route::post('/lapor-temuan', [MahasiswaController::class, 'storeTemuan']);
    Route::post('/lapor-hilang', [MahasiswaController::class, 'storeHilang']);
    Route::patch('/lapor-hilang/{id}/selesai', [MahasiswaController::class, 'markHilangFound']);
    Route::post('/barang-temuan/{id_barang}/klaim', [MahasiswaController::class, 'storeKlaim']);
});

// 4. Admin Kampus (Operasional Posko — terisolasi per id_kampus)
Route::prefix('admin')->middleware(['api.auth', 'role:AdminKampus'])->group(function (): void {
    Route::get('/dashboard', [AdminController::class, 'dashboard']);

    Route::prefix('master')->group(function (): void {
        Route::get('/gedung', [AdminController::class, 'gedungIndex']);
        Route::post('/gedung', [AdminController::class, 'gedungStore']);
        Route::put('/gedung/{id}', [AdminController::class, 'gedungUpdate']);
        Route::delete('/gedung/{id}', [AdminController::class, 'gedungDestroy']);

        Route::get('/posko', [AdminController::class, 'poskoIndex']);
        Route::post('/posko', [AdminController::class, 'poskoStore']);
        Route::put('/posko/{id}', [AdminController::class, 'poskoUpdate']);
        Route::delete('/posko/{id}', [AdminController::class, 'poskoDestroy']);

        Route::get('/loker', [AdminController::class, 'lokerIndex']);
        Route::post('/loker', [AdminController::class, 'lokerStore']);
        Route::put('/loker/{id}', [AdminController::class, 'lokerUpdate']);
        Route::delete('/loker/{id}', [AdminController::class, 'lokerDestroy']);
    });

    Route::get('/serah-terima/tahap-1', [AdminController::class, 'tahap1Index']);
    Route::post('/serah-terima/tahap-1', [AdminController::class, 'tahap1Store']);
    Route::post('/serah-terima/tahap-2', [AdminController::class, 'tahap2Store']);

    Route::get('/klaim', [AdminController::class, 'klaimIndex']);
    Route::patch('/klaim/{kode}/status', [AdminController::class, 'klaimUpdateStatus']);
    Route::post('/klaim/manual', [AdminController::class, 'klaimManualStore']);

    Route::get('/pengumuman-hilang', [AdminController::class, 'pengumumanIndex']);
    Route::post('/pengumuman-hilang', [AdminController::class, 'pengumumanStore']);
    Route::patch('/pengumuman-hilang/{id}/selesai', [AdminController::class, 'pengumumanMarkFound']);

    Route::get('/retensi', [AdminController::class, 'retensiIndex']);
    Route::patch('/retensi', [AdminController::class, 'retensiProses']);

    Route::get('/audit-log', [AdminController::class, 'auditLogIndex']);

    Route::get('/media/foto-asli/{id_barang}', [AdminController::class, 'mediaFotoAsli']);
    Route::get('/media/serah-terima/{id_serah_terima}', [AdminController::class, 'mediaSerahTerima']);
});

// 5. Super Admin
Route::prefix('superadmin')->middleware(['api.auth', 'role:SuperAdmin'])->group(function (): void {
    Route::get('/statistik', [SuperAdminController::class, 'statistik']);

    Route::get('/kampus', [SuperAdminController::class, 'kampusIndex']);
    Route::post('/kampus', [SuperAdminController::class, 'kampusStore']);
    Route::put('/kampus/{id}', [SuperAdminController::class, 'kampusUpdate']);
    Route::delete('/kampus/{id}', [SuperAdminController::class, 'kampusDestroy']);

    Route::get('/admin-kampus', [SuperAdminController::class, 'adminIndex']);
    Route::post('/admin-kampus', [SuperAdminController::class, 'adminStore']);
    Route::put('/admin-kampus/{id}', [SuperAdminController::class, 'adminUpdate']);
    Route::delete('/admin-kampus/{id}', [SuperAdminController::class, 'adminDestroy']);
});
