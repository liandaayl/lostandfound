<?php

namespace App\Http\Controllers;

use App\Models\BarangTemuan;
use App\Models\GedungLokasi;
use App\Models\Kampus;
use App\Models\PoskoKeamanan;
use App\Support\DomainKategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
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

        $stats = [
            'total_kampus' => $kampusList->count(),
            'total_tersedia' => $kampusList->sum('tersedia_count'),
            'total_pengumuman' => $kampusList->sum('hilang_aktif_count'),
            'total_selesai' => BarangTemuan::where('status_barang', 'Selesai')->count(),
            'total_lintas_kampus' => DB::table('klaim')
                ->whereRaw("fn_cek_lintas_kampus(kode_klaim) = 'Lintas Kampus'")
                ->count(),
        ];

        $recentTemuan = DB::table('v_katalog_temuan_publik')
            ->select('v_katalog_temuan_publik.*')
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari_simpan')
            ->orderByDesc('waktu_lapor')
            ->limit(6)
            ->get();

        $recentHilang = DB::table('v_papan_pengumuman_hilang')
            ->orderByDesc('waktu_posting')
            ->limit(6)
            ->get();

        $kategoriRaw = BarangTemuan::query()
            ->selectRaw('kategori_barang, COUNT(*) AS total')
            ->groupBy('kategori_barang')
            ->pluck('total', 'kategori_barang');

        $kategoriChart = [
            'labels' => DomainKategori::KATEGORI_LIST,
            'values' => array_map(
                fn (string $kat) => (int) ($kategoriRaw[$kat] ?? 0),
                DomainKategori::KATEGORI_LIST
            ),
        ];

        return view('public.index', [
            'kampusList' => $kampusList,
            'stats' => $stats,
            'recentTemuan' => $recentTemuan,
            'recentHilang' => $recentHilang,
            'kategoriChart' => $kategoriChart,
        ]);
    }

    public function showKampus(Request $request, string $id_kampus): View
    {
        $kampus = Kampus::findOrFail($id_kampus);
        $allKampus = Kampus::orderBy('nama_kampus')->get();

        $tab = $request->query('tab', 'temuan');
        if (! in_array($tab, ['temuan', 'hilang'], true)) {
            $tab = 'temuan';
        }

        $q = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        if ($kategori !== '' && ! in_array($kategori, DomainKategori::KATEGORI_LIST, true)) {
            $kategori = '';
        }

        // Tab 1: Barang Temuan di Posko via sp_cari_barang_kampus (reads v_katalog_temuan_publik)
        $temuanRaw = collect(DB::select('CALL sp_cari_barang_kampus(?, ?)', [
            $kampus->id_kampus,
            $q !== '' ? $q : null,
        ]));

        if ($kategori !== '') {
            $temuanRaw = $temuanRaw->filter(fn ($item) => $item->kategori_barang === $kategori)->values();
        }

        $perPage = 12;
        $temuanPage = max(1, (int) $request->query('temuan_page', 1));
        $temuanPaginator = new LengthAwarePaginator(
            $temuanRaw->forPage($temuanPage, $perPage)->values(),
            $temuanRaw->count(),
            $perPage,
            $temuanPage,
            [
                'path' => $request->url(),
                'pageName' => 'temuan_page',
                'query' => $request->query(),
            ]
        );

        // Tab 2: Papan Pengumuman Barang Hilang via v_papan_pengumuman_hilang
        $pengumumanQuery = DB::table('v_papan_pengumuman_hilang')
            ->where('id_kampus', $kampus->id_kampus);

        if ($q !== '') {
            $pengumumanQuery->where(function ($sub) use ($q): void {
                $sub->where('nama_barang', 'like', "%{$q}%")
                    ->orWhere('deskripsi_detail', 'like', "%{$q}%")
                    ->orWhere('nama_gedung', 'like', "%{$q}%");
            });
        }

        if ($kategori !== '') {
            $pengumumanQuery->where('kategori_barang', $kategori);
        }

        $pengumumanPaginator = $pengumumanQuery
            ->orderByDesc('waktu_posting')
            ->paginate(12, ['*'], 'hilang_page')
            ->withQueryString();

        return view('public.kampus', [
            'kampus' => $kampus,
            'allKampus' => $allKampus,
            'tab' => $tab,
            'q' => $q,
            'kategori' => $kategori,
            'kategoriList' => DomainKategori::KATEGORI_LIST,
            'temuanList' => $temuanPaginator,
            'temuanTotal' => $temuanRaw->count(),
            'pengumumanList' => $pengumumanPaginator,
        ]);
    }

    public function detailBarang(string $id_barang): View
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
                'id_penemu',
            ])
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari_simpan')
            ->with(['kampus', 'lokasi', 'loker.posko'])
            ->where('id_barang', $id_barang)
            ->firstOrFail();

        $isPenemuSendiri = auth()->check() && $barang->id_penemu === auth()->user()->id_pengguna;
        $barang->makeHidden('id_penemu');

        $poskoNama = $barang->loker?->posko?->nama_posko
            ?? PoskoKeamanan::where('id_kampus', $barang->id_kampus)->value('nama_posko')
            ?? 'Posko Keamanan Kampus';

        return view('public.detail-barang', [
            'barang' => $barang,
            'poskoNama' => $poskoNama,
            'isPenemuSendiri' => $isPenemuSendiri,
        ]);
    }

    public function getLokasiByKampus(string $id_kampus): JsonResponse
    {
        $lokasi = GedungLokasi::query()
            ->where('id_kampus', $id_kampus)
            ->orderBy('nama_gedung')
            ->orderBy('lantai_zona')
            ->get(['id_lokasi', 'nama_gedung', 'lantai_zona']);

        return response()->json($lokasi);
    }
}
