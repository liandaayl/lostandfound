<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Models\SerahTerima;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    public function showFotoAsli(Request $request, string $id_barang): BinaryFileResponse
    {
        $barang = BarangTemuan::findOrFail($id_barang);

        if ($barang->id_kampus !== $request->user()->id_kampus) {
            abort(403, 'Akses ditolak: Foto asli hanya dapat diakses Admin Kampus lokasi barang.');
        }

        return $this->servePrivateOrLegacy($barang->foto_asli_admin);
    }

    public function showSerahTerimaBukti(Request $request, string $id_serah_terima): BinaryFileResponse
    {
        $serahTerima = SerahTerima::with('barangTemuan:id_barang,id_kampus')
            ->findOrFail($id_serah_terima);

        if ($serahTerima->barangTemuan?->id_kampus !== $request->user()->id_kampus) {
            abort(403, 'Akses ditolak: Bukti serah terima bukan milik kampus Anda.');
        }

        return $this->servePrivateOrLegacy($serahTerima->foto_bukti);
    }

    private function servePrivateOrLegacy(string $path): BinaryFileResponse
    {
        $clean = ltrim($path, '/');

        if (Storage::disk('local')->exists($clean)) {
            return response()->file(Storage::disk('local')->path($clean));
        }

        $legacyPublicPath = public_path($clean);
        if (str_starts_with($clean, 'img/') && file_exists($legacyPublicPath)) {
            return response()->file($legacyPublicPath);
        }

        abort(404, 'Berkas foto tidak ditemukan.');
    }
}
