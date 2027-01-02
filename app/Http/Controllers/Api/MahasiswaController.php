<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Models\GedungLokasi;
use App\Models\Klaim;
use App\Models\PengumumanHilang;
use App\Models\PoskoKeamanan;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use App\Services\ImagePrivacyService;
use App\Support\DomainKategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    use ApiResponses;

    public function aktivitas(Request $request): JsonResponse
    {
        $user = $request->user();

        $temuanList = BarangTemuan::query()
            ->select([
                'id_barang',
                'nama_barang',
                'kategori_barang',
                'deskripsi_publik',
                'foto_publik',
                'status_barang',
                'waktu_lapor',
                'id_kampus',
                'id_lokasi',
                'id_loker',
            ])
            ->with(['kampus', 'lokasi', 'loker.posko'])
            ->where('id_penemu', $user->id_pengguna)
            ->orderByDesc('waktu_lapor')
            ->get()
            ->map(function (BarangTemuan $item): array {
                $arr = $item->toArray();
                $arr['foto_publik_url'] = ImagePrivacyService::publicUrl($item->foto_publik);

                return $arr;
            });

        $klaimList = Klaim::query()
            ->select('klaim.*')
            ->selectRaw('fn_cek_lintas_kampus(klaim.kode_klaim) AS status_integrasi')
            ->with([
                'barangTemuan' => fn ($q) => $q->select([
                    'id_barang',
                    'nama_barang',
                    'kategori_barang',
                    'foto_publik',
                    'status_barang',
                    'id_kampus',
                    'id_loker',
                ])->with(['kampus', 'loker.posko']),
                'serahTerima:id_serah_terima,kode_klaim,waktu_serah_terima,catatan_berita_acara',
                'adminVerifikator:id_pengguna,nama_lengkap',
            ])
            ->where('id_pengguna', $user->id_pengguna)
            ->orderByDesc('waktu_klaim')
            ->get();

        $pengumumanList = PengumumanHilang::query()
            ->with(['kampus', 'lokasi'])
            ->where('id_pengguna', $user->id_pengguna)
            ->orderByDesc('waktu_posting')
            ->get()
            ->map(function (PengumumanHilang $item): array {
                $arr = $item->toArray();
                $arr['foto_jelas_url'] = ImagePrivacyService::publicUrl($item->foto_jelas);

                return $arr;
            });

        return $this->ok([
            'temuan' => $temuanList,
            'klaim' => $klaimList,
            'pengumuman' => $pengumumanList,
        ], 'Riwayat aktivitas mahasiswa.');
    }

    public function storeTemuan(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'id_kampus' => ['required', 'exists:kampus,id_kampus'],
            'id_lokasi' => ['required', 'exists:gedung_lokasi,id_lokasi'],
            'nama_barang' => ['required', 'string', 'max:120'],
            'kategori_barang' => ['required', Rule::in(DomainKategori::KATEGORI_LIST)],
            'deskripsi_publik' => ['required', 'string', 'max:255'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'pertanyaan_rahasia' => ['required', 'string', 'max:255'],
            'jawaban_rahasia' => ['required', 'string', 'max:255'],
        ]);

        $lokasi = GedungLokasi::where('id_lokasi', $validated['id_lokasi'])
            ->where('id_kampus', $validated['id_kampus'])
            ->first();

        if (! $lokasi) {
            return $this->fail(
                'Gedung/lokasi yang dipilih tidak termasuk dalam kampus tersebut.',
                422,
                ['id_lokasi' => ['Gedung/lokasi tidak termasuk dalam kampus tersebut.']]
            );
        }

        $paths = $imageService->storeTemuanPhotos($request->file('foto'));

        try {
            $barang = BarangTemuan::create([
                'id_barang' => $idGenerator->generate('barang_temuan'),
                'nama_barang' => trim($validated['nama_barang']),
                'kategori_barang' => $validated['kategori_barang'],
                'deskripsi_publik' => trim($validated['deskripsi_publik']),
                'foto_publik' => $paths['foto_publik'],
                'foto_asli_admin' => $paths['foto_asli_admin'],
                'pertanyaan_rahasia' => trim($validated['pertanyaan_rahasia']),
                'jawaban_rahasia' => trim($validated['jawaban_rahasia']),
                'status_barang' => 'Menunggu Titip',
                'waktu_lapor' => now(),
                'id_kampus' => $validated['id_kampus'],
                'id_lokasi' => $validated['id_lokasi'],
                'id_loker' => null,
                'id_penemu' => $request->user()->id_pengguna,
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        $poskoTujuan = PoskoKeamanan::where('id_kampus', $barang->id_kampus)
            ->orderBy('nama_posko')
            ->get(['id_posko', 'nama_posko']);

        return $this->created([
            'barang' => [
                'id_barang' => $barang->id_barang,
                'nama_barang' => $barang->nama_barang,
                'kategori_barang' => $barang->kategori_barang,
                'deskripsi_publik' => $barang->deskripsi_publik,
                'foto_publik_url' => ImagePrivacyService::publicUrl($barang->foto_publik),
                'pertanyaan_rahasia' => $barang->pertanyaan_rahasia,
                'status_barang' => $barang->status_barang,
                'waktu_lapor' => $barang->waktu_lapor,
                'id_kampus' => $barang->id_kampus,
                'id_lokasi' => $barang->id_lokasi,
            ],
            'posko_tujuan' => $poskoTujuan,
        ], 'Laporan temuan berhasil dicatat. Silakan titipkan barang ke Posko Keamanan terkait.');
    }

    public function storeHilang(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'id_kampus' => ['required', 'exists:kampus,id_kampus'],
            'id_lokasi' => ['required', 'exists:gedung_lokasi,id_lokasi'],
            'nama_barang' => ['required', 'string', 'max:120'],
            'kategori_barang' => ['required', Rule::in(DomainKategori::KATEGORI_LIST)],
            'deskripsi_detail' => ['required', 'string', 'max:2000'],
            'perkiraan_waktu_hilang' => ['required', 'date', 'before_or_equal:now'],
            'kontak_pelapor' => ['required', 'string', 'max:30'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $lokasi = GedungLokasi::where('id_lokasi', $validated['id_lokasi'])
            ->where('id_kampus', $validated['id_kampus'])
            ->first();

        if (! $lokasi) {
            return $this->fail(
                'Gedung/lokasi yang dipilih tidak termasuk dalam kampus tersebut.',
                422,
                ['id_lokasi' => ['Gedung/lokasi tidak termasuk dalam kampus tersebut.']]
            );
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
                'nama_pelapor_umum' => null,
                'kontak_pelapor' => trim($validated['kontak_pelapor']),
                'status_pengumuman' => 'Dicari',
                'waktu_posting' => now(),
                'id_kampus' => $validated['id_kampus'],
                'id_lokasi' => $validated['id_lokasi'],
                'id_pengguna' => $request->user()->id_pengguna,
            ]);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        $data = $pengumuman->load(['kampus', 'lokasi'])->toArray();
        $data['foto_jelas_url'] = ImagePrivacyService::publicUrl($pengumuman->foto_jelas);

        return $this->created($data, 'Pengumuman barang hilang berhasil dipublikasikan.');
    }

    public function markHilangFound(Request $request, string $id): JsonResponse
    {
        $pengumuman = PengumumanHilang::where('id_pengumuman', $id)
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->first();

        if (! $pengumuman) {
            return $this->fail('Pengumuman hilang tidak ditemukan atau bukan milik Anda.', 404);
        }

        $pengumuman->update(['status_pengumuman' => 'Sudah Ditemukan']);

        return $this->ok($pengumuman->fresh(), "Pengumuman \"{$pengumuman->nama_barang}\" ditandai Sudah Ditemukan.");
    }

    public function storeKlaim(
        Request $request,
        string $id_barang,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'nomor_identitas' => ['required', 'string', 'max:30'],
            'jawaban_pengklaim' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $klaim = DB::transaction(function () use ($request, $id_barang, $validated, $idGenerator): Klaim {
                $barang = BarangTemuan::where('id_barang', $id_barang)
                    ->lockForUpdate()
                    ->first();

                if (! $barang) {
                    throw new \InvalidArgumentException('Barang temuan tidak ditemukan.');
                }

                if ($barang->status_barang !== 'Tersedia di Posko') {
                    throw new \RuntimeException('Barang ini sudah tidak tersedia untuk diajukan klaim.');
                }

                if ($barang->id_penemu === $request->user()->id_pengguna) {
                    throw new \RuntimeException('Akun penemu tidak dapat mengajukan klaim untuk barang yang dilaporkannya sendiri.');
                }

                return Klaim::create([
                    'kode_klaim' => $idGenerator->generate('klaim'),
                    'tipe_pengklaim' => 'MAHASISWA',
                    'nama_pengklaim_umum' => null,
                    'no_hp_umum' => null,
                    'jenis_identitas' => 'KTM',
                    'nomor_identitas' => trim($validated['nomor_identitas']),
                    'jawaban_pengklaim' => trim($validated['jawaban_pengklaim']),
                    'status_klaim' => 'Menunggu Verifikasi',
                    'waktu_klaim' => now(),
                    'id_barang' => $barang->id_barang,
                    'id_pengguna' => $request->user()->id_pengguna,
                    'id_admin_verifikator' => null,
                ]);
            });
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage(), 404);
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), 422);
        } catch (QueryException $e) {
            return $this->fail($translator->toUserMessage($e), 422);
        }

        $row = Klaim::query()
            ->select('klaim.*')
            ->selectRaw('fn_cek_lintas_kampus(klaim.kode_klaim) AS status_integrasi')
            ->where('kode_klaim', $klaim->kode_klaim)
            ->first();

        return $this->created($row, "Klaim {$klaim->kode_klaim} berhasil dikirim.");
    }
}
