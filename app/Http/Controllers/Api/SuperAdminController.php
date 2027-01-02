<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Models\Kampus;
use App\Models\Klaim;
use App\Models\Loker;
use App\Models\Pengguna;
use App\Models\PengumumanHilang;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SuperAdminController extends Controller
{
    use ApiResponses;

    public function statistik(): JsonResponse
    {
        $totalBarang = BarangTemuan::count();
        $totalSelesai = BarangTemuan::where('status_barang', 'Selesai')->count();

        $stats = [
            'total_kampus' => Kampus::count(),
            'total_admin' => Pengguna::where('role', 'AdminKampus')->count(),
            'total_mahasiswa' => Pengguna::where('role', 'Mahasiswa')->count(),
            'total_barang' => $totalBarang,
            'total_selesai' => $totalSelesai,
            'total_tersedia' => BarangTemuan::whereIn('status_barang', ['Tersedia di Posko', 'Dalam Klaim'])->count(),
            'total_pengumuman_aktif' => PengumumanHilang::where('status_pengumuman', 'Dicari')->count(),
            'total_lintas_kampus' => Klaim::whereRaw("fn_cek_lintas_kampus(kode_klaim) = 'Lintas Kampus'")->count(),
            'total_loker' => Loker::count(),
            'total_loker_kosong' => Loker::where('status_loker', 'Kosong')->count(),
            'rasio_kembali' => $totalBarang > 0 ? (int) round(($totalSelesai / $totalBarang) * 100) : 0,
        ];

        $lokasiAktif = Kampus::orderBy('nama_kampus')
            ->get(['id_kampus', 'nama_kampus', 'alamat_kota']);

        return $this->ok([
            'statistik' => $stats,
            'lokasi_kampus_aktif' => $lokasiAktif,
        ], 'Statistik aktivitas sistem lintas kampus.');
    }

    // --- Kampus Mitra ---
    public function kampusIndex(): JsonResponse
    {
        $list = Kampus::withCount(['pengguna', 'poskoKeamanan', 'barangTemuan'])
            ->orderBy('id_kampus')
            ->paginate(7);

        return $this->paginated($list, null, 'Daftar kampus mitra.');
    }

    public function kampusStore(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'nama_kampus' => ['required', 'string', 'max:150'],
            'domain_email' => ['required', 'string', 'max:100'],
            'alamat_kota' => ['required', 'string', 'max:100'],
            'batas_simpan_hari' => ['required', 'integer', 'min:7', 'max:365'],
        ]);

        try {
            $kampus = Kampus::create([
                'id_kampus' => $idGenerator->generate('kampus'),
                'nama_kampus' => trim($validated['nama_kampus']),
                'domain_email' => ltrim(strtolower(trim($validated['domain_email'])), '@'),
                'alamat_kota' => trim($validated['alamat_kota']),
                'batas_simpan_hari' => (int) $validated['batas_simpan_hari'],
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->created($kampus, 'Kampus mitra baru berhasil ditambahkan.');
    }

    public function kampusUpdate(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $kampus = Kampus::find($id);
        if (! $kampus) {
            return $this->fail('Kampus mitra tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'nama_kampus' => ['required', 'string', 'max:150'],
            'domain_email' => ['required', 'string', 'max:100'],
            'alamat_kota' => ['required', 'string', 'max:100'],
            'batas_simpan_hari' => ['required', 'integer', 'min:7', 'max:365'],
        ]);

        try {
            $kampus->update([
                'nama_kampus' => trim($validated['nama_kampus']),
                'domain_email' => ltrim(strtolower(trim($validated['domain_email'])), '@'),
                'alamat_kota' => trim($validated['alamat_kota']),
                'batas_simpan_hari' => (int) $validated['batas_simpan_hari'],
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->ok($kampus->fresh(), 'Data kampus mitra berhasil diperbarui.');
    }

    public function kampusDestroy(string $id, DbExceptionTranslator $translator): JsonResponse
    {
        $kampus = Kampus::find($id);
        if (! $kampus) {
            return $this->fail('Kampus mitra tidak ditemukan.', 404);
        }

        try {
            $kampus->delete();
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 409);
        }

        return $this->ok(null, 'Kampus mitra berhasil dihapus.');
    }

    // --- Admin Kampus ---
    public function adminIndex(): JsonResponse
    {
        $list = Pengguna::with('kampus')
            ->where('role', 'AdminKampus')
            ->orderBy('id_kampus')
            ->orderBy('nama_lengkap')
            ->paginate(7);

        return $this->paginated($list, null, 'Daftar akun Admin Kampus.');
    }

    public function adminStore(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'nim_nip' => ['required', 'string', 'max:30'],
            'no_hp' => ['required', 'string', 'max:20'],
            'id_kampus' => ['required', 'exists:kampus,id_kampus'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $admin = Pengguna::create([
                'id_pengguna' => $idGenerator->generate('pengguna'),
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'nim_nip' => trim($validated['nim_nip']),
                'no_hp' => trim($validated['no_hp']),
                'role' => 'AdminKampus',
                'id_kampus' => $validated['id_kampus'],
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->created($admin->load('kampus'), 'Akun Admin Kampus berhasil diterbitkan.');
    }

    public function adminUpdate(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $admin = Pengguna::where('id_pengguna', $id)
            ->where('role', 'AdminKampus')
            ->first();

        if (! $admin) {
            return $this->fail('Akun Admin Kampus tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'nim_nip' => ['required', 'string', 'max:30'],
            'no_hp' => ['required', 'string', 'max:20'],
            'id_kampus' => ['required', 'exists:kampus,id_kampus'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $payload = [
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'email' => strtolower(trim($validated['email'])),
            'nim_nip' => trim($validated['nim_nip']),
            'no_hp' => trim($validated['no_hp']),
            'id_kampus' => $validated['id_kampus'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        try {
            $admin->update($payload);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->ok($admin->fresh('kampus'), 'Data Admin Kampus berhasil diperbarui.');
    }

    public function adminDestroy(string $id, DbExceptionTranslator $translator): JsonResponse
    {
        $admin = Pengguna::where('id_pengguna', $id)
            ->where('role', 'AdminKampus')
            ->first();

        if (! $admin) {
            return $this->fail('Akun Admin Kampus tidak ditemukan.', 404);
        }

        try {
            $admin->delete();
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 409);
        }

        return $this->ok(null, 'Akun Admin Kampus berhasil dihapus.');
    }
}
