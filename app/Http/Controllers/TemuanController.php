<?php

namespace App\Http\Controllers;

use App\Models\BarangTemuan;
use App\Models\GedungLokasi;
use App\Models\Kampus;
use App\Models\PoskoKeamanan;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use App\Services\ImagePrivacyService;
use App\Support\DomainKategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TemuanController extends Controller
{
    public function create(Request $request): View
    {
        $kampusList = Kampus::orderBy('nama_kampus')->get();
        $selectedKampus = old('id_kampus', $request->query('kampus', $request->user()->id_kampus));

        $lokasiList = $selectedKampus
            ? GedungLokasi::where('id_kampus', $selectedKampus)->orderBy('nama_gedung')->get()
            : collect();

        return view('mahasiswa.lapor-temuan', [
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
            'deskripsi_publik' => ['required', 'string', 'max:255'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'pertanyaan_rahasia' => ['required', 'string', 'max:255'],
            'jawaban_rahasia' => ['required', 'string', 'max:255'],
        ], [
            'id_kampus.required' => 'Kampus lokasi penemuan wajib dipilih.',
            'id_lokasi.required' => 'Gedung / lokasi penemuan wajib dipilih.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'kategori_barang.required' => 'Kategori barang wajib dipilih.',
            'deskripsi_publik.required' => 'Deskripsi ringkas publik wajib diisi.',
            'foto.required' => 'Foto barang temuan wajib diunggah.',
            'foto.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
            'pertanyaan_rahasia.required' => 'Pertanyaan rahasia untuk verifikasi pemilik wajib diisi.',
            'jawaban_rahasia.required' => 'Jawaban rahasia wajib diisi.',
        ]);

        $lokasi = GedungLokasi::where('id_lokasi', $validated['id_lokasi'])
            ->where('id_kampus', $validated['id_kampus'])
            ->first();

        if (! $lokasi) {
            return back()->withInput()->withErrors([
                'id_lokasi' => 'Gedung/lokasi yang dipilih tidak termasuk dalam kampus tersebut.',
            ]);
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
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('temuan.instruksi', $barang->id_barang)
            ->with('success', 'Laporan temuan berhasil dicatat. Silakan titipkan barang ke Posko Keamanan terkait.');
    }

    public function instruksi(Request $request, string $id_barang): View
    {
        $barang = BarangTemuan::with(['kampus', 'lokasi'])
            ->where('id_barang', $id_barang)
            ->where('id_penemu', $request->user()->id_pengguna)
            ->firstOrFail();

        $poskoList = PoskoKeamanan::where('id_kampus', $barang->id_kampus)
            ->orderBy('nama_posko')
            ->get();

        return view('mahasiswa.instruksi-titip', [
            'barang' => $barang,
            'poskoList' => $poskoList,
        ]);
    }
}
