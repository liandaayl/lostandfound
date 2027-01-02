<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangTemuan;
use App\Models\GedungLokasi;
use App\Models\Klaim;
use App\Models\Loker;
use App\Models\PengumumanHilang;
use App\Models\PoskoKeamanan;
use App\Models\SerahTerima;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use App\Services\ImagePrivacyService;
use App\Support\DomainKategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminController extends Controller
{
    use ApiResponses;

    public function dashboard(Request $request): JsonResponse
    {
        $idKampus = $request->user()->id_kampus;
        $lokerKosongRow = DB::selectOne('SELECT fn_hitung_loker_kosong(?) AS total', [$idKampus]);

        $kpi = [
            'barang_di_posko' => BarangTemuan::where('id_kampus', $idKampus)
                ->whereIn('status_barang', ['Tersedia di Posko', 'Dalam Klaim'])
                ->count(),
            'loker_kosong' => (int) ($lokerKosongRow->total ?? 0),
            'antrean_titip' => BarangTemuan::where('id_kampus', $idKampus)
                ->where('status_barang', 'Menunggu Titip')
                ->count(),
            'klaim_menunggu' => Klaim::where('status_klaim', 'Menunggu Verifikasi')
                ->whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus))
                ->count(),
            'mendekati_retensi' => BarangTemuan::where('id_kampus', $idKampus)
                ->where('status_barang', 'Tersedia di Posko')
                ->whereRaw('fn_sisa_hari_retensi(id_barang) <= 5')
                ->count(),
            'selesai' => BarangTemuan::where('id_kampus', $idKampus)
                ->where('status_barang', 'Selesai')
                ->count(),
            'hilang_aktif' => PengumumanHilang::where('id_kampus', $idKampus)
                ->where('status_pengumuman', 'Dicari')
                ->count(),
        ];

        $posko = PoskoKeamanan::where('id_kampus', $idKampus)
            ->withCount([
                'loker',
                'loker as loker_terisi_count' => fn ($q) => $q->where('status_loker', 'Terisi'),
                'loker as loker_kosong_count' => fn ($q) => $q->where('status_loker', 'Kosong'),
            ])
            ->orderBy('nama_posko')
            ->get();

        $recentHilang = PengumumanHilang::with(['lokasi:id_lokasi,nama_gedung,lantai_zona', 'pengguna:id_pengguna,nama_lengkap,nim_nip'])
            ->where('id_kampus', $idKampus)
            ->where('status_pengumuman', 'Dicari')
            ->orderByDesc('waktu_posting')
            ->limit(5)
            ->get();

        return $this->ok([
            'kpi' => $kpi,
            'posko' => $posko,
            'recent_hilang' => $recentHilang,
        ], 'Ringkasan operasional posko.');
    }

    // --- Master Gedung ---
    public function gedungIndex(Request $request): JsonResponse
    {
        $list = GedungLokasi::where('id_kampus', $request->user()->id_kampus)
            ->withCount(['barangTemuan', 'pengumumanHilang'])
            ->orderBy('nama_gedung')
            ->orderBy('lantai_zona')
            ->paginate(7);

        return $this->paginated($list, null, 'Daftar gedung & lokasi kampus.');
    }

    public function gedungStore(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'lantai_zona' => ['required', 'string', 'max:60'],
        ]);

        try {
            $gedung = GedungLokasi::create([
                'id_lokasi' => $idGenerator->generate('gedung_lokasi'),
                'nama_gedung' => trim($validated['nama_gedung']),
                'lantai_zona' => trim($validated['lantai_zona']),
                'id_kampus' => $request->user()->id_kampus,
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->created($gedung, 'Data gedung/lokasi berhasil ditambahkan.');
    }

    public function gedungUpdate(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $gedung = GedungLokasi::where('id_lokasi', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->first();

        if (! $gedung) {
            return $this->fail('Data gedung/lokasi tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'lantai_zona' => ['required', 'string', 'max:60'],
        ]);

        try {
            $gedung->update([
                'nama_gedung' => trim($validated['nama_gedung']),
                'lantai_zona' => trim($validated['lantai_zona']),
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->ok($gedung->fresh(), 'Data gedung/lokasi berhasil diperbarui.');
    }

    public function gedungDestroy(Request $request, string $id, DbExceptionTranslator $translator): JsonResponse
    {
        $gedung = GedungLokasi::where('id_lokasi', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->first();

        if (! $gedung) {
            return $this->fail('Data gedung/lokasi tidak ditemukan.', 404);
        }

        try {
            $gedung->delete();
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 409);
        }

        return $this->ok(null, 'Data gedung/lokasi berhasil dihapus.');
    }

    // --- Master Posko ---
    public function poskoIndex(Request $request): JsonResponse
    {
        $list = PoskoKeamanan::where('id_kampus', $request->user()->id_kampus)
            ->withCount([
                'loker',
                'loker as loker_kosong_count' => fn ($q) => $q->where('status_loker', 'Kosong'),
            ])
            ->orderBy('nama_posko')
            ->paginate(7);

        return $this->paginated($list, null, 'Daftar posko keamanan.');
    }

    public function poskoStore(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'nama_posko' => ['required', 'string', 'max:100'],
        ]);

        try {
            $posko = PoskoKeamanan::create([
                'id_posko' => $idGenerator->generate('posko_keamanan'),
                'nama_posko' => trim($validated['nama_posko']),
                'id_kampus' => $request->user()->id_kampus,
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->created($posko, 'Posko keamanan berhasil ditambahkan.');
    }

    public function poskoUpdate(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $posko = PoskoKeamanan::where('id_posko', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->first();

        if (! $posko) {
            return $this->fail('Posko keamanan tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'nama_posko' => ['required', 'string', 'max:100'],
        ]);

        try {
            $posko->update(['nama_posko' => trim($validated['nama_posko'])]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->ok($posko->fresh(), 'Nama posko keamanan berhasil diperbarui.');
    }

    public function poskoDestroy(Request $request, string $id, DbExceptionTranslator $translator): JsonResponse
    {
        $posko = PoskoKeamanan::where('id_posko', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->first();

        if (! $posko) {
            return $this->fail('Posko keamanan tidak ditemukan.', 404);
        }

        try {
            $posko->delete();
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 409);
        }

        return $this->ok(null, 'Posko keamanan berhasil dihapus.');
    }

    // --- Master Loker ---
    public function lokerIndex(Request $request): JsonResponse
    {
        $idKampus = $request->user()->id_kampus;

        $list = Loker::with('posko')
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $idKampus))
            ->orderBy('id_posko')
            ->orderBy('kode_loker')
            ->paginate(7);

        return $this->paginated($list, null, 'Daftar loker penyimpanan.');
    }

    public function lokerStore(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $idKampus = $request->user()->id_kampus;

        $validated = $request->validate([
            'id_posko' => ['required', 'exists:posko_keamanan,id_posko'],
            'kode_loker' => ['required', 'string', 'max:15'],
        ]);

        $posko = PoskoKeamanan::where('id_posko', $validated['id_posko'])
            ->where('id_kampus', $idKampus)
            ->first();

        if (! $posko) {
            return $this->fail('Posko keamanan bukan milik kampus Anda.', 403);
        }

        try {
            $loker = Loker::create([
                'id_loker' => $idGenerator->generate('loker'),
                'kode_loker' => trim($validated['kode_loker']),
                'status_loker' => 'Kosong',
                'id_posko' => $validated['id_posko'],
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->created($loker->load('posko'), 'Loker baru berhasil ditambahkan.');
    }

    public function lokerUpdate(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $idKampus = $request->user()->id_kampus;

        $loker = Loker::where('id_loker', $id)
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $idKampus))
            ->first();

        if (! $loker) {
            return $this->fail('Data loker tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'id_posko' => ['required', 'exists:posko_keamanan,id_posko'],
            'kode_loker' => ['required', 'string', 'max:15'],
        ]);

        $posko = PoskoKeamanan::where('id_posko', $validated['id_posko'])
            ->where('id_kampus', $idKampus)
            ->first();

        if (! $posko) {
            return $this->fail('Posko keamanan bukan milik kampus Anda.', 403);
        }

        try {
            $loker->update([
                'id_posko' => $validated['id_posko'],
                'kode_loker' => trim($validated['kode_loker']),
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->ok($loker->fresh('posko'), 'Data loker berhasil diperbarui.');
    }

    public function lokerDestroy(Request $request, string $id, DbExceptionTranslator $translator): JsonResponse
    {
        $loker = Loker::where('id_loker', $id)
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $request->user()->id_kampus))
            ->first();

        if (! $loker) {
            return $this->fail('Data loker tidak ditemukan.', 404);
        }

        if ($loker->status_loker === 'Terisi') {
            return $this->fail('Loker sedang terisi barang dan tidak dapat dihapus.', 422);
        }

        try {
            $loker->delete();
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 409);
        }

        return $this->ok(null, 'Loker berhasil dihapus.');
    }

    // --- Serah Terima Tahap 1 & Tahap 2 ---
    public function tahap1Index(Request $request): JsonResponse
    {
        $idKampus = $request->user()->id_kampus;

        $antreanBarang = BarangTemuan::with(['lokasi', 'penemu:id_pengguna,nama_lengkap,nim_nip'])
            ->where('id_kampus', $idKampus)
            ->where('status_barang', 'Menunggu Titip')
            ->orderBy('waktu_lapor')
            ->get()
            ->map(function (BarangTemuan $item): array {
                $arr = $item->toArray();
                $arr['foto_asli_url'] = url('/api/admin/media/foto-asli/'.$item->id_barang);

                return $arr;
            });

        $lokerKosong = Loker::with('posko')
            ->where('status_loker', 'Kosong')
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $idKampus))
            ->orderBy('id_posko')
            ->orderBy('kode_loker')
            ->get();

        $riwayatTahap1 = SerahTerima::with(['barangTemuan.loker.posko', 'admin:id_pengguna,nama_lengkap'])
            ->where('tahap_serah_terima', 'PENITIPAN_KE_POSKO')
            ->whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus))
            ->orderByDesc('waktu_serah_terima')
            ->limit(15)
            ->get();

        return $this->ok([
            'antrean_barang' => $antreanBarang,
            'loker_kosong' => $lokerKosong,
            'riwayat_tahap_1' => $riwayatTahap1,
        ], 'Antrean penitipan barang dan loker kosong.');
    }

    public function tahap1Store(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'id_loker' => ['required', 'exists:loker,id_loker'],
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'catatan_berita_acara' => ['required', 'string', 'max:2000'],
        ]);

        $idSerahTerima = $idGenerator->generate('serah_terima');
        $fotoBuktiPath = $imageService->storeSerahTerimaPhoto($request->file('foto_bukti'));

        try {
            DB::statement('CALL sp_terima_titipan_posko(?, ?, ?, ?, ?, ?)', [
                $idSerahTerima,
                $validated['id_barang'],
                $validated['id_loker'],
                $request->user()->id_pengguna,
                $fotoBuktiPath,
                trim($validated['catatan_berita_acara']),
            ]);
        } catch (QueryException $e) {
            Storage::disk('local')->delete($fotoBuktiPath);

            return $this->fail($translator->toUserMessage($e), 422);
        }

        $record = SerahTerima::with('barangTemuan.loker.posko')->find($idSerahTerima);

        return $this->created($record, "Serah Terima Tahap 1 ({$idSerahTerima}) berhasil.");
    }

    public function tahap2Store(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'kode_klaim' => ['required', 'exists:klaim,kode_klaim'],
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'catatan_berita_acara' => ['required', 'string', 'max:2000'],
        ]);

        $barang = BarangTemuan::findOrFail($validated['id_barang']);
        if ($barang->id_kampus !== $request->user()->id_kampus) {
            return $this->fail('Akses ditolak: Barang bukan milik kampus Anda.', 403);
        }

        $idSerahTerima = $idGenerator->generate('serah_terima');
        $fotoBuktiPath = $imageService->storeSerahTerimaPhoto($request->file('foto_bukti'));

        try {
            $record = SerahTerima::create([
                'id_serah_terima' => $idSerahTerima,
                'tahap_serah_terima' => 'PENGAMBILAN_DARI_POSKO',
                'waktu_serah_terima' => now(),
                'foto_bukti' => $fotoBuktiPath,
                'catatan_berita_acara' => trim($validated['catatan_berita_acara']),
                'id_barang' => $validated['id_barang'],
                'id_admin' => $request->user()->id_pengguna,
                'kode_klaim' => $validated['kode_klaim'],
            ]);
        } catch (QueryException $e) {
            Storage::disk('local')->delete($fotoBuktiPath);

            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->created($record->load('barangTemuan'), "Serah Terima Tahap 2 ({$idSerahTerima}) selesai.");
    }

    // --- Verifikasi Klaim & Manual Non-Mahasiswa ---
    public function klaimIndex(Request $request): JsonResponse
    {
        $admin = $request->user()->load('kampus');
        $statusFilter = trim((string) $request->query('status', ''));

        $query = DB::table('v_monitoring_klaim_admin')
            ->select('v_monitoring_klaim_admin.*')
            ->selectRaw('fn_cek_lintas_kampus(kode_klaim) AS status_integrasi')
            ->where('kampus_lokasi_barang', $admin->kampus->nama_kampus);

        if (in_array($statusFilter, ['Menunggu Verifikasi', 'Disetujui', 'Ditolak'], true)) {
            $query->where('status_klaim', $statusFilter);
        }

        $items = $query->orderByDesc('waktu_klaim')->get()->map(function ($item) {
            $item->foto_asli_url = url('/api/admin/media/foto-asli/'.$item->id_barang);
            if ($item->kode_berita_acara_ambil) {
                $item->bukti_ambil_url = url('/api/admin/media/serah-terima/'.$item->kode_berita_acara_ambil);
            }

            return $item;
        });

        return $this->ok($items, 'Daftar pengajuan klaim kampus.');
    }

    public function klaimUpdateStatus(
        Request $request,
        string $kode,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'status_klaim' => ['required', Rule::in(['Disetujui', 'Ditolak'])],
        ]);

        $klaim = Klaim::with('barangTemuan:id_barang,id_kampus')->find($kode);
        if (! $klaim) {
            return $this->fail('Klaim tidak ditemukan.', 404);
        }

        if ($klaim->barangTemuan?->id_kampus !== $request->user()->id_kampus) {
            return $this->fail('Akses ditolak: Klaim bukan untuk barang kampus Anda.', 403);
        }

        if ($klaim->status_klaim !== 'Menunggu Verifikasi') {
            return $this->fail('Klaim ini sudah diverifikasi sebelumnya.', 422);
        }

        try {
            $klaim->update([
                'status_klaim' => $validated['status_klaim'],
                'id_admin_verifikator' => $request->user()->id_pengguna,
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->ok($klaim->fresh(), "Status klaim {$kode} diperbarui menjadi {$validated['status_klaim']}.");
    }

    public function klaimManualStore(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'nama_pengklaim_umum' => ['required', 'string', 'max:120'],
            'no_hp_umum' => ['required', 'string', 'max:20'],
            'jenis_identitas' => ['required', Rule::in(['KTP', 'SIM'])],
            'nomor_identitas' => ['required', 'string', 'max:30'],
            'jawaban_pengklaim' => ['required', 'string', 'max:2000'],
        ]);

        $kodeKlaim = $idGenerator->generate('klaim');

        try {
            DB::statement('CALL sp_input_klaim_non_mahasiswa(?, ?, ?, ?, ?, ?, ?, ?)', [
                $kodeKlaim,
                $validated['id_barang'],
                trim($validated['nama_pengklaim_umum']),
                trim($validated['no_hp_umum']),
                $validated['jenis_identitas'],
                trim($validated['nomor_identitas']),
                trim($validated['jawaban_pengklaim']),
                $request->user()->id_pengguna,
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->created(Klaim::find($kodeKlaim), "Klaim manual non-mahasiswa ({$kodeKlaim}) berhasil dicatat.");
    }

    // --- Pengumuman Barang Hilang (Mahasiswa & Tamu di Kampus) ---
    public function pengumumanIndex(Request $request): JsonResponse
    {
        $idKampus = $request->user()->id_kampus;
        $statusFilter = trim((string) $request->query('status', ''));

        $query = PengumumanHilang::with(['lokasi', 'pengguna:id_pengguna,nama_lengkap,nim_nip,email'])
            ->where('id_kampus', $idKampus);

        if (in_array($statusFilter, ['Dicari', 'Sudah Ditemukan'], true)) {
            $query->where('status_pengumuman', $statusFilter);
        }

        $paginator = $query
            ->orderByRaw("CASE WHEN status_pengumuman = 'Dicari' THEN 0 ELSE 1 END")
            ->orderByDesc('waktu_posting')
            ->paginate(7);

        $items = collect($paginator->items())->map(function (PengumumanHilang $item): array {
            $arr = $item->toArray();
            $arr['foto_jelas_url'] = ImagePrivacyService::publicUrl($item->foto_jelas);
            $arr['tipe_pelapor'] = $item->id_pengguna ? 'Mahasiswa' : 'Umum';

            return $arr;
        })->values();

        return $this->paginated($paginator, $items, 'Daftar laporan barang hilang kampus.');
    }

    public function pengumumanStore(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $idKampus = $request->user()->id_kampus;

        $validated = $request->validate([
            'id_lokasi' => ['required', 'exists:gedung_lokasi,id_lokasi'],
            'nama_barang' => ['required', 'string', 'max:120'],
            'kategori_barang' => ['required', Rule::in(DomainKategori::KATEGORI_LIST)],
            'deskripsi_detail' => ['required', 'string', 'max:2000'],
            'perkiraan_waktu_hilang' => ['required', 'date', 'before_or_equal:now'],
            'nama_pelapor_umum' => ['required', 'string', 'max:120'],
            'kontak_pelapor' => ['required', 'string', 'max:30'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $lokasi = GedungLokasi::where('id_lokasi', $validated['id_lokasi'])
            ->where('id_kampus', $idKampus)
            ->first();

        if (! $lokasi) {
            return $this->fail('Lokasi bukan milik kampus Anda.', 403);
        }

        $fotoJelas = $imageService->storePengumumanPhoto($request->file('foto'));

        try {
            $pengumuman = PengumumanHilang::create([
                'id_pengumuman' => $idGenerator->generate('pengumuman_hilang'),
                'nama_barang' => trim($validated['nama_barang']),
                'kategori_barang' => $validated['kategori_barang'],
                'deskripsi_detail' => trim($validated['deskripsi_detail']),
                'foto_jelas' => $fotoJelas,
                'perkiraan_waktu_hilang' => $validated['perkiraan_waktu_hilang'],
                'nama_pelapor_umum' => trim($validated['nama_pelapor_umum']),
                'kontak_pelapor' => trim($validated['kontak_pelapor']),
                'status_pengumuman' => 'Dicari',
                'waktu_posting' => now(),
                'id_kampus' => $idKampus,
                'id_lokasi' => $validated['id_lokasi'],
                'id_pengguna' => null,
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        $data = $pengumuman->load('lokasi')->toArray();
        $data['foto_jelas_url'] = ImagePrivacyService::publicUrl($pengumuman->foto_jelas);

        return $this->created($data, 'Pengumuman kehilangan tamu berhasil dipublikasikan.');
    }

    public function pengumumanMarkFound(Request $request, string $id): JsonResponse
    {
        $pengumuman = PengumumanHilang::where('id_pengumuman', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->first();

        if (! $pengumuman) {
            return $this->fail('Laporan kehilangan tidak ditemukan.', 404);
        }

        $pengumuman->update(['status_pengumuman' => 'Sudah Ditemukan']);

        return $this->ok($pengumuman->fresh(), "Laporan \"{$pengumuman->nama_barang}\" ditandai Sudah Ditemukan.");
    }

    // --- Retensi & Audit Log ---
    public function retensiIndex(Request $request): JsonResponse
    {
        $idKampus = $request->user()->id_kampus;

        $expired = BarangTemuan::query()
            ->select('barang_temuan.*')
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari')
            ->with(['lokasi', 'loker.posko'])
            ->where('id_kampus', $idKampus)
            ->where('status_barang', 'Tersedia di Posko')
            ->whereRaw('fn_sisa_hari_retensi(id_barang) <= 0')
            ->orderBy('waktu_lapor')
            ->get();

        $activeMonitoring = BarangTemuan::query()
            ->select('barang_temuan.*')
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari')
            ->with(['lokasi', 'loker.posko'])
            ->where('id_kampus', $idKampus)
            ->where('status_barang', 'Tersedia di Posko')
            ->whereRaw('fn_sisa_hari_retensi(id_barang) > 0')
            ->orderByRaw('fn_sisa_hari_retensi(id_barang) ASC')
            ->get();

        $history = BarangTemuan::with(['lokasi', 'loker.posko'])
            ->where('id_kampus', $idKampus)
            ->whereIn('status_barang', DomainKategori::STATUS_RETENSI_ALL)
            ->orderByDesc('waktu_lapor')
            ->limit(20)
            ->get();

        return $this->ok([
            'expired' => $expired,
            'active_monitoring' => $activeMonitoring,
            'history' => $history,
        ], 'Data masa simpan dan retensi barang.');
    }

    public function retensiProses(Request $request, DbExceptionTranslator $translator): JsonResponse
    {
        $validated = $request->validate([
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'status_akhir' => ['required', Rule::in(DomainKategori::STATUS_RETENSI_ALL)],
        ]);

        $barang = BarangTemuan::findOrFail($validated['id_barang']);

        if ($barang->id_kampus !== $request->user()->id_kampus) {
            return $this->fail('Akses ditolak: Barang bukan milik kampus Anda.', 403);
        }

        if ($barang->status_barang !== 'Tersedia di Posko') {
            return $this->fail('Hanya barang berstatus Tersedia di Posko yang dapat diproses retensinya.', 422);
        }

        try {
            $barang->update(['status_barang' => $validated['status_akhir']]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        return $this->ok($barang->fresh(), "Retensi {$barang->id_barang} berhasil diproses.");
    }

    public function auditLogIndex(Request $request): JsonResponse
    {
        $idKampus = $request->user()->id_kampus;
        $aksi = trim((string) $request->query('aksi', ''));

        $query = AuditLog::with(['barangTemuan:id_barang,nama_barang,id_kampus', 'aktor:id_pengguna,nama_lengkap,role'])
            ->whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus));

        if ($aksi !== '') {
            $query->where('jenis_aksi', $aksi);
        }

        $logs = $query->orderByDesc('waktu_log')->orderByDesc('id_log')->paginate(20);

        return $this->paginated($logs, null, 'Riwayat audit log kampus.');
    }

    // --- Private Media via API Token ---
    public function mediaFotoAsli(Request $request, string $id_barang): BinaryFileResponse|JsonResponse
    {
        $barang = BarangTemuan::find($id_barang);
        if (! $barang) {
            return $this->fail('Barang tidak ditemukan.', 404);
        }

        if ($barang->id_kampus !== $request->user()->id_kampus) {
            return $this->fail('Akses ditolak: Foto asli hanya dapat diakses Admin Kampus lokasi barang.', 403);
        }

        return $this->servePrivateFile($barang->foto_asli_admin);
    }

    public function mediaSerahTerima(Request $request, string $id_serah_terima): BinaryFileResponse|JsonResponse
    {
        $st = SerahTerima::with('barangTemuan:id_barang,id_kampus')->find($id_serah_terima);
        if (! $st) {
            return $this->fail('Berita acara serah terima tidak ditemukan.', 404);
        }

        if ($st->barangTemuan?->id_kampus !== $request->user()->id_kampus) {
            return $this->fail('Akses ditolak: Bukti serah terima bukan milik kampus Anda.', 403);
        }

        return $this->servePrivateFile($st->foto_bukti);
    }

    private function servePrivateFile(string $path): BinaryFileResponse|JsonResponse
    {
        $clean = ltrim($path, '/');

        if (Storage::disk('local')->exists($clean)) {
            return response()->file(Storage::disk('local')->path($clean));
        }

        $legacyPublicPath = public_path($clean);
        if (str_starts_with($clean, 'img/') && file_exists($legacyPublicPath)) {
            return response()->file($legacyPublicPath);
        }

        return $this->fail('Berkas foto tidak ditemukan.', 404);
    }
}
