<?php

namespace App\Http\Controllers;

use App\Models\GedungLokasi;
use App\Models\Kampus;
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

class PengumumanController extends Controller
{
    public function create(Request $request): View
    {
        $kampusList = Kampus::orderBy('nama_kampus')->get();
        $selectedKampus = old('id_kampus', $request->query('kampus', $request->user()->id_kampus));

        $lokasiList = $selectedKampus
            ? GedungLokasi::where('id_kampus', $selectedKampus)->orderBy('nama_gedung')->get()
            : collect();

        return view('mahasiswa.lapor-hilang', [
            'kampusList' => $kampusList,
            'lokasiList' => $lokasiList,
            'selectedKampus' => $selectedKampus,
            'kategoriList' => DomainKategori::KATEGORI_LIST,
        ]);
    }

    public function store(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'id_kampus' => ['required', 'exists:kampus,id_kampus'],
            'id_lokasi' => ['required', 'exists:gedung_lokasi,id_lokasi'],
            'nama_barang' => ['required', 'string', 'max:120'],
            'kategori_barang' => ['required', Rule::in(DomainKategori::KATEGORI_LIST)],
            'deskripsi_detail' => ['required', 'string', 'max:2000'],
            'perkiraan_waktu_hilang' => ['required', 'date', 'before_or_equal:now'],
            'kontak_pelapor' => ['required', 'string', 'max:30'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'id_kampus.required' => 'Kampus lokasi kehilangan wajib dipilih.',
            'id_lokasi.required' => 'Gedung / lokasi perkiraan hilang wajib dipilih.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'kategori_barang.required' => 'Kategori barang wajib dipilih.',
            'deskripsi_detail.required' => 'Deskripsi detail barang wajib diisi.',
            'perkiraan_waktu_hilang.required' => 'Perkiraan waktu hilang wajib diisi.',
            'perkiraan_waktu_hilang.before_or_equal' => 'Perkiraan waktu hilang tidak boleh di masa depan.',
            'kontak_pelapor.required' => 'Kontak yang dapat dihubungi wajib diisi.',
            'foto.required' => 'Foto jelas barang yang hilang wajib diunggah.',
        ]);

        $lokasi = GedungLokasi::where('id_lokasi', $validated['id_lokasi'])
            ->where('id_kampus', $validated['id_kampus'])
            ->first();

        if (! $lokasi) {
            return back()->withInput()->withErrors([
                'id_lokasi' => 'Gedung/lokasi yang dipilih tidak termasuk dalam kampus tersebut.',
            ]);
        }

        $fotoJelas = $imageService->storePengumumanPhoto($request->file('foto'));
        $now = now();

        try {
            PengumumanHilang::create([
                'id_pengumuman' => $idGenerator->generate('pengumuman_hilang'),
                'nama_barang' => trim($validated['nama_barang']),
                'kategori_barang' => $validated['kategori_barang'],
                'deskripsi_detail' => trim($validated['deskripsi_detail']),
                'foto_jelas' => $fotoJelas,
                'perkiraan_waktu_hilang' => $validated['perkiraan_waktu_hilang'],
                'nama_pelapor_umum' => null,
                'kontak_pelapor' => trim($validated['kontak_pelapor']),
                'status_pengumuman' => 'Dicari',
                'waktu_posting' => $now,
                'id_kampus' => $validated['id_kampus'],
                'id_lokasi' => $validated['id_lokasi'],
                'id_pengguna' => $request->user()->id_pengguna,
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('mahasiswa.aktivitas', ['tab' => 'pengumuman'])
            ->with('success', 'Pengumuman barang hilang berhasil dipublikasikan di papan pengumuman kampus.');
    }

    public function markFound(Request $request, string $id): RedirectResponse
    {
        $pengumuman = PengumumanHilang::where('id_pengumuman', $id)
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->firstOrFail();

        $pengumuman->update([
            'status_pengumuman' => 'Sudah Ditemukan',
        ]);

        return redirect()->route('mahasiswa.aktivitas', ['tab' => 'pengumuman'])
            ->with('success', "Pengumuman \"{$pengumuman->nama_barang}\" telah ditandai Sudah Ditemukan.");
    }
}
