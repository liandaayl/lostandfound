<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Models\Loker;
use App\Models\SerahTerima;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use App\Services\ImagePrivacyService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SerahTerimaController extends Controller
{
    public function indexTahap1(Request $request): View
    {
        $idKampus = $request->user()->id_kampus;

        $antreanBarang = BarangTemuan::with(['lokasi', 'penemu:id_pengguna,nama_lengkap,nim_nip'])
            ->where('id_kampus', $idKampus)
            ->where('status_barang', 'Menunggu Titip')
            ->orderBy('waktu_lapor')
            ->get();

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

        return view('admin.serah-terima.tahap1', [
            'antreanBarang' => $antreanBarang,
            'lokerKosong' => $lokerKosong,
            'riwayatTahap1' => $riwayatTahap1,
        ]);
    }

    public function storeTahap1(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'id_loker' => ['required', 'exists:loker,id_loker'],
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'catatan_berita_acara' => ['required', 'string', 'max:2000'],
        ], [
            'id_barang.required' => 'Barang temuan wajib dipilih.',
            'id_loker.required' => 'Loker penyimpanan wajib dipilih.',
            'foto_bukti.required' => 'Foto bukti serah terima wajib diunggah.',
            'catatan_berita_acara.required' => 'Catatan berita acara wajib diisi.',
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

            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.serah-terima.tahap1')
            ->with('success', "Serah Terima Tahap 1 ({$idSerahTerima}) berhasil. Barang kini berstatus Tersedia di Posko.");
    }

    public function storeTahap2(
        Request $request,
        IdGeneratorService $idGenerator,
        ImagePrivacyService $imageService,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'kode_klaim' => ['required', 'exists:klaim,kode_klaim'],
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'catatan_berita_acara' => ['required', 'string', 'max:2000'],
        ], [
            'kode_klaim.required' => 'Kode klaim wajib tersedia.',
            'foto_bukti.required' => 'Foto bukti penyerahan barang wajib diunggah.',
            'catatan_berita_acara.required' => 'Catatan berita acara pengambilan wajib diisi.',
        ]);

        $barang = BarangTemuan::findOrFail($validated['id_barang']);
        if ($barang->id_kampus !== $request->user()->id_kampus) {
            abort(403, 'Akses ditolak: Barang bukan milik kampus Anda.');
        }

        $idSerahTerima = $idGenerator->generate('serah_terima');
        $fotoBuktiPath = $imageService->storeSerahTerimaPhoto($request->file('foto_bukti'));

        try {
            SerahTerima::create([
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

            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.klaim.index')
            ->with('success', "Serah Terima Tahap 2 ({$idSerahTerima}) selesai. Loker otomatis dikosongkan dan status barang menjadi Selesai.");
    }
}
