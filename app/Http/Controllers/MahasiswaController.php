<?php

namespace App\Http\Controllers;

use App\Models\BarangTemuan;
use App\Models\Klaim;
use App\Models\PengumumanHilang;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function aktivitas(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab', 'temuan');

        if (! in_array($tab, ['temuan', 'klaim', 'pengumuman'], true)) {
            $tab = 'temuan';
        }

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
            ->get();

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
            ->get();

        return view('mahasiswa.aktivitas', [
            'tab' => $tab,
            'temuanList' => $temuanList,
            'klaimList' => $klaimList,
            'pengumumanList' => $pengumumanList,
        ]);
    }
}
