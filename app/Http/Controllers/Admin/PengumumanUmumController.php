<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GedungLokasi;
use App\Models\PengumumanHilang;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use App\Services\ImagePrivacyService;
use App\Support\DomainKategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengumumanUmumController extends Controller
{
    public function create(Request $request): View
    {
        $idKampus = $request->user()->id_kampus;
        $statusFilter = trim((string) $request->query('status', ''));
        if (! in_array($statusFilter, ['', 'Dicari', 'Sudah Ditemukan'], true)) {
            $statusFilter = '';
        }

        $lokasiList = GedungLokasi::where('id_kampus', $idKampus)
            ->orderBy('nama_gedung')
            ->orderBy('lantai_zona')
            ->get();

        $query = PengumumanHilang::with([
            'lokasi',
            'pengguna:id_pengguna,nama_lengkap,nim_nip,email',
        ])
            ->where('id_kampus', $idKampus);

        if ($statusFilter !== '') {
            $query->where('status_pengumuman', $statusFilter);
        }

        $daftarPengumuman = $query
            ->orderByRaw("CASE WHEN status_pengumuman = 'Dicari' THEN 0 ELSE 1 END")
            ->orderByDesc('waktu_posting')
            ->paginate(7)
            ->withQueryString();

        $counts = [
            'total' => PengumumanHilang::where('id_kampus', $idKampus)->count(),
            'dicari' => PengumumanHilang::where('id_kampus', $idKampus)->where('status_pengumuman', 'Dicari')->count(),
            'mahasiswa' => PengumumanHilang::where('id_kampus', $idKampus)->whereNotNull('id_pengguna')->count(),
            'umum' => PengumumanHilang::where('id_kampus', $idKampus)->whereNull('id_pengguna')->count(),
        ];

        return view('admin.pengumuman-umum', [
            'lokasiList' => $lokasiList,
            'kategoriList' => DomainKategori::KATEGORI_LIST,
            'daftarPengumuman' => $daftarPengumuman,
            'statusFilter' => $statusFilter,
            'counts' => $counts,
        ]);
    }

    public function store(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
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
        ], [
            'id_lokasi.required' => 'Lokasi perkiraan hilang wajib dipilih.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'kategori_barang.required' => 'Kategori barang wajib dipilih.',
            'deskripsi_detail.required' => 'Deskripsi detail barang wajib diisi.',
            'perkiraan_waktu_hilang.before_or_equal' => 'Perkiraan waktu hilang tidak boleh melebihi waktu saat ini.',
            'nama_pelapor_umum.required' => 'Nama pelapor umum/tamu wajib diisi.',
            'kontak_pelapor.required' => 'Kontak pelapor wajib diisi.',
            'foto.required' => 'Foto barang hilang wajib diunggah.',
        ]);

        GedungLokasi::where('id_lokasi', $validated['id_lokasi'])
            ->where('id_kampus', $idKampus)
            ->firstOrFail();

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
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.pengumuman-umum.create')
            ->with('success', "Pengumuman kehilangan ({$pengumuman->id_pengumuman}) berhasil dipublikasikan.");
    }

    public function markFound(Request $request, string $id): RedirectResponse
    {
        $pengumuman = PengumumanHilang::where('id_pengumuman', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->firstOrFail();

        $pengumuman->update([
            'status_pengumuman' => 'Sudah Ditemukan',
        ]);

        return redirect()->route('admin.pengumuman-umum.create')
            ->with('success', "Laporan \"{$pengumuman->nama_barang}\" ditandai Sudah Ditemukan.");
    }
}
