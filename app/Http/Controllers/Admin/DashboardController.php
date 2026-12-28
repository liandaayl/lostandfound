<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangTemuan;
use App\Models\Klaim;
use App\Models\Loker;
use App\Models\PengumumanHilang;
use App\Models\PoskoKeamanan;
use App\Support\DomainKategori;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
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

        $lokerList = Loker::with([
            'posko:id_posko,nama_posko',
            'barangTemuan' => fn ($q) => $q
                ->whereIn('status_barang', ['Tersedia di Posko', 'Dalam Klaim'])
                ->select('id_barang', 'nama_barang', 'status_barang', 'kategori_barang', 'id_loker'),
        ])
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $idKampus))
            ->orderBy('kode_loker')
            ->get();

        $poskoList = PoskoKeamanan::where('id_kampus', $idKampus)
            ->withCount([
                'loker',
                'loker as loker_terisi_count' => fn ($q) => $q->where('status_loker', 'Terisi'),
                'loker as loker_kosong_count' => fn ($q) => $q->where('status_loker', 'Kosong'),
            ])
            ->orderBy('nama_posko')
            ->get();

        $totalLoker = $lokerList->count();
        $lokerTerisi = $lokerList->where('status_loker', 'Terisi')->count();
        $persenLokerTerisi = $totalLoker > 0 ? (int) round(($lokerTerisi / $totalLoker) * 100) : 0;

        $kategoriCountsRaw = BarangTemuan::where('id_kampus', $idKampus)
            ->selectRaw('kategori_barang, COUNT(*) as total')
            ->groupBy('kategori_barang')
            ->pluck('total', 'kategori_barang');

        $totalBarang = max(1, (int) $kategoriCountsRaw->sum());
        $topKategori = collect(DomainKategori::KATEGORI_LIST)
            ->map(function (string $kat) use ($kategoriCountsRaw, $totalBarang): array {
                $count = (int) ($kategoriCountsRaw[$kat] ?? 0);

                return [
                    'nama' => $kat,
                    'jumlah' => $count,
                    'persen' => (int) round(($count / $totalBarang) * 100),
                ];
            })
            ->sortByDesc('jumlah')
            ->take(3)
            ->values();

        // 14-day timeline activity from audit_log
        $startDate = Carbon::today()->subDays(13);
        $dailyCountsRaw = AuditLog::whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus))
            ->where('waktu_log', '>=', $startDate->copy()->startOfDay())
            ->selectRaw('DATE(waktu_log) as tgl, COUNT(*) as total')
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $timelineLabels = [];
        $timelineValues = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $startDate->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $timelineLabels[] = $day->format('d M');
            $timelineValues[] = (int) ($dailyCountsRaw[$key] ?? 0);
        }

        $timelineChart = [
            'labels' => $timelineLabels,
            'values' => $timelineValues,
            'total' => array_sum($timelineValues),
        ];

        $statusRaw = BarangTemuan::where('id_kampus', $idKampus)
            ->selectRaw('status_barang, COUNT(*) as total')
            ->groupBy('status_barang')
            ->pluck('total', 'status_barang');

        $retensiTotal = (int) (($statusRaw['Dihibahkan'] ?? 0)
            + ($statusRaw['Dimusnahkan'] ?? 0)
            + ($statusRaw['Diserahkan ke Instansi'] ?? 0)
            + ($statusRaw['Diarsipkan'] ?? 0));

        $statusChart = [
            'labels' => ['Menunggu Titip', 'Tersedia di Posko', 'Dalam Klaim', 'Selesai', 'Retensi'],
            'values' => [
                (int) ($statusRaw['Menunggu Titip'] ?? 0),
                (int) ($statusRaw['Tersedia di Posko'] ?? 0),
                (int) ($statusRaw['Dalam Klaim'] ?? 0),
                (int) ($statusRaw['Selesai'] ?? 0),
                $retensiTotal,
            ],
        ];

        $recentLogs = AuditLog::with(['barangTemuan:id_barang,nama_barang,id_kampus', 'aktor:id_pengguna,nama_lengkap'])
            ->whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus))
            ->orderByDesc('waktu_log')
            ->orderByDesc('id_log')
            ->limit(5)
            ->get();

        $pendingKlaim = Klaim::with(['barangTemuan:id_barang,nama_barang,id_kampus', 'pengguna:id_pengguna,nama_lengkap'])
            ->select('klaim.*')
            ->selectRaw('fn_cek_lintas_kampus(klaim.kode_klaim) AS status_integrasi')
            ->where('status_klaim', 'Menunggu Verifikasi')
            ->whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus))
            ->orderByDesc('waktu_klaim')
            ->limit(5)
            ->get();

        $recentHilang = PengumumanHilang::with(['lokasi:id_lokasi,nama_gedung,lantai_zona', 'pengguna:id_pengguna,nama_lengkap,nim_nip'])
            ->where('id_kampus', $idKampus)
            ->where('status_pengumuman', 'Dicari')
            ->orderByDesc('waktu_posting')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'kpi' => $kpi,
            'lokerList' => $lokerList,
            'poskoList' => $poskoList,
            'totalLoker' => $totalLoker,
            'lokerTerisi' => $lokerTerisi,
            'persenLokerTerisi' => $persenLokerTerisi,
            'topKategori' => $topKategori,
            'timelineChart' => $timelineChart,
            'statusChart' => $statusChart,
            'recentLogs' => $recentLogs,
            'pendingKlaim' => $pendingKlaim,
            'recentHilang' => $recentHilang,
        ]);
    }
}
