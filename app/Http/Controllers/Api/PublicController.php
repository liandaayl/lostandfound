<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Models\GedungLokasi;
use App\Models\Kampus;
use App\Models\PoskoKeamanan;
use App\Services\ImagePrivacyService;
use App\Services\WilayahApiService;
use App\Support\DomainKategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    use ApiResponses;

    public function kategori(): JsonResponse
    {
        return $this->ok(DomainKategori::KATEGORI_LIST, 'Daftar kategori barang.');
    }

    public function wilayahProvinces(WilayahApiService $wilayah): JsonResponse
    {
        $items = $wilayah->getProvinces();

        if ($items === []) {
            return $this->fail(
                'Gagal mengambil data provinsi dari API Wilayah Indonesia.',
                502,
                $wilayah->getLastError() ? ['detail' => [$wilayah->getLastError()]] : null
            );
        }

        return $this->ok([
            'provider' => 'emsifa.com/api-wilayah-indonesia',
            'provinces' => $items,
        ], 'Daftar provinsi dari API Wilayah Indonesia.');
    }

    public function wilayahRegencies(string $province_id, WilayahApiService $wilayah): JsonResponse
    {
        $items = $wilayah->getRegencies($province_id);

        if ($items === []) {
            $err = $wilayah->getLastError();
            $code = $err && str_contains($err, 'HTTP 404') ? 404 : ($err ? 502 : 404);

            return $this->fail(
                'Data kota/kabupaten tidak ditemukan atau gagal memuat dari API Wilayah Indonesia.',
                $code,
                $err ? ['detail' => [$err]] : null
            );
        }

        return $this->ok([
            'provider' => 'emsifa.com/api-wilayah-indonesia',
            'province_id' => preg_replace('/[^0-9]/', '', $province_id),
            'regencies' => $items,
        ], 'Daftar kota/kabupaten dari API Wilayah Indonesia.');
    }

    public function kampus(): JsonResponse
    {
        $kampusList = Kampus::query()
            ->select('kampus.*')
            ->selectRaw('fn_hitung_loker_kosong(id_kampus) AS loker_kosong')
            ->withCount([
                'barangTemuan as tersedia_count' => fn ($q) => $q->where('status_barang', 'Tersedia di Posko'),
                'barangTemuan as selesai_count' => fn ($q) => $q->where('status_barang', 'Selesai'),
                'pengumumanHilang as hilang_aktif_count' => fn ($q) => $q->where('status_pengumuman', 'Dicari'),
            ])
            ->orderBy('nama_kampus')
            ->get();

        return $this->ok($kampusList, 'Daftar kampus mitra.');
    }

    /**
     * Plain JSON array preserved for existing Blade dynamic location dropdowns + Postman usage.
     */
    public function lokasiByKampus(string $id_kampus): JsonResponse
    {
        $lokasi = GedungLokasi::query()
            ->where('id_kampus', $id_kampus)
            ->orderBy('nama_gedung')
            ->orderBy('lantai_zona')
            ->get(['id_lokasi', 'nama_gedung', 'lantai_zona']);

        return response()->json($lokasi);
    }

    public function barangTemuan(Request $request): JsonResponse
    {
        $idKampus = trim((string) $request->query('kampus', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $q = trim((string) $request->query('q', ''));
        $perPage = max(1, min(50, (int) $request->query('per_page', 12)));
        $page = max(1, (int) $request->query('page', 1));

        if ($idKampus !== '') {
            $rows = collect(DB::select('CALL sp_cari_barang_kampus(?, ?)', [
                $idKampus,
                $q !== '' ? $q : null,
            ]));

            if ($kategori !== '' && in_array($kategori, DomainKategori::KATEGORI_LIST, true)) {
                $rows = $rows->filter(fn ($item) => $item->kategori_barang === $kategori)->values();
            }

            $rows = $rows->map(function ($item) {
                $item->foto_publik_url = ImagePrivacyService::publicUrl($item->foto_publik);

                return $item;
            });

            $paginator = new LengthAwarePaginator(
                $rows->forPage($page, $perPage)->values(),
                $rows->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            return $this->paginated($paginator, null, 'Daftar barang temuan tersedia di posko.');
        }

        $query = DB::table('v_katalog_temuan_publik')
            ->select('v_katalog_temuan_publik.*')
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari_simpan');

        if ($kategori !== '' && in_array($kategori, DomainKategori::KATEGORI_LIST, true)) {
            $query->where('kategori_barang', $kategori);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama_barang', 'like', "%{$q}%")
                    ->orWhere('kategori_barang', 'like', "%{$q}%")
                    ->orWhere('deskripsi_publik', 'like', "%{$q}%")
                    ->orWhere('nama_gedung', 'like', "%{$q}%");
            });
        }

        $paginator = $query->orderByDesc('waktu_lapor')->paginate($perPage);
        $items = collect($paginator->items())->map(function ($item) {
            $item->foto_publik_url = ImagePrivacyService::publicUrl($item->foto_publik);

            return $item;
        })->values();

        return $this->paginated($paginator, $items, 'Daftar barang temuan tersedia di posko.');
    }

    public function detailBarang(string $id_barang): JsonResponse
    {
        // Eksplisit memilih kolom publik — tidak mengekspos foto_asli_admin dan jawaban_rahasia
        $barang = BarangTemuan::query()
            ->select([
                'id_barang',
                'nama_barang',
                'kategori_barang',
                'deskripsi_publik',
                'foto_publik',
                'pertanyaan_rahasia',
                'status_barang',
                'waktu_lapor',
                'id_kampus',
                'id_lokasi',
                'id_loker',
            ])
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari_simpan')
            ->with(['kampus', 'lokasi', 'loker.posko'])
            ->where('id_barang', $id_barang)
            ->first();

        if (! $barang) {
            return $this->fail('Barang temuan tidak ditemukan.', 404);
        }

        $poskoNama = $barang->loker?->posko?->nama_posko
            ?? PoskoKeamanan::where('id_kampus', $barang->id_kampus)->value('nama_posko')
            ?? 'Posko Keamanan Kampus';

        $data = $barang->toArray();
        $data['foto_publik_url'] = ImagePrivacyService::publicUrl($barang->foto_publik);
        $data['posko_nama'] = $poskoNama;

        return $this->ok($data, 'Detail barang temuan.');
    }

    public function pengumumanHilang(Request $request): JsonResponse
    {
        $idKampus = trim((string) $request->query('kampus', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $q = trim((string) $request->query('q', ''));
        $perPage = max(1, min(50, (int) $request->query('per_page', 12)));

        $query = DB::table('v_papan_pengumuman_hilang');

        if ($idKampus !== '') {
            $query->where('id_kampus', $idKampus);
        }

        if ($kategori !== '' && in_array($kategori, DomainKategori::KATEGORI_LIST, true)) {
            $query->where('kategori_barang', $kategori);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama_barang', 'like', "%{$q}%")
                    ->orWhere('deskripsi_detail', 'like', "%{$q}%")
                    ->orWhere('nama_gedung', 'like', "%{$q}%");
            });
        }

        $paginator = $query->orderByDesc('waktu_posting')->paginate($perPage);
        $items = collect($paginator->items())->map(function ($item) {
            $item->foto_jelas_url = ImagePrivacyService::publicUrl($item->foto_jelas);

            return $item;
        })->values();

        return $this->paginated($paginator, $items, 'Daftar pengumuman barang hilang aktif.');
    }
}
