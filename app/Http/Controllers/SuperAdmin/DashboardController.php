<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangTemuan;
use App\Models\Kampus;
use App\Models\Klaim;
use App\Models\Loker;
use App\Models\Pengguna;
use App\Models\PengumumanHilang;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalBarang = BarangTemuan::count();
        $totalSelesai = BarangTemuan::where('status_barang', 'Selesai')->count();

        $stats = [
            'total_kampus' => Kampus::count(),
            'total_admin' => Pengguna::where('role', 'AdminKampus')->count(),
            'total_mahasiswa' => Pengguna::where('role', 'Mahasiswa')->count(),
            'total_barang' => $totalBarang,
            'total_selesai' => $totalSelesai,
            'total_tersedia' => BarangTemuan::whereIn('status_barang', ['Tersedia di Posko', 'Dalam Klaim'])->count(),
            'total_pengumuman_aktif' => PengumumanHilang::where('status_pengumuman', 'Dicari')->count(),
            'total_lintas_kampus' => Klaim::whereRaw("fn_cek_lintas_kampus(kode_klaim) = 'Lintas Kampus'")->count(),
            'total_loker' => Loker::count(),
            'total_loker_kosong' => Loker::where('status_loker', 'Kosong')->count(),
            'rasio_kembali' => $totalBarang > 0 ? (int) round(($totalSelesai / $totalBarang) * 100) : 0,
        ];

        $kampusStats = Kampus::query()
            ->select('kampus.*')
            ->selectRaw('fn_hitung_loker_kosong(id_kampus) AS loker_kosong')
            ->withCount([
                'pengguna as admin_count' => fn ($q) => $q->where('role', 'AdminKampus'),
                'pengguna as mahasiswa_count' => fn ($q) => $q->where('role', 'Mahasiswa'),
                'barangTemuan as total_barang_count',
                'barangTemuan as tersedia_count' => fn ($q) => $q->where('status_barang', 'Tersedia di Posko'),
                'barangTemuan as selesai_count' => fn ($q) => $q->where('status_barang', 'Selesai'),
                'pengumumanHilang as pengumuman_aktif_count' => fn ($q) => $q->where('status_pengumuman', 'Dicari'),
            ])
            ->orderBy('nama_kampus')
            ->get();

        $kampusChart = [
            'labels' => $kampusStats->pluck('nama_kampus')->values()->all(),
            'tersedia' => $kampusStats->pluck('tersedia_count')->map(fn ($v) => (int) $v)->values()->all(),
            'selesai' => $kampusStats->pluck('selesai_count')->map(fn ($v) => (int) $v)->values()->all(),
            'hilang' => $kampusStats->pluck('pengumuman_aktif_count')->map(fn ($v) => (int) $v)->values()->all(),
        ];

        $klaimAsalRaw = Klaim::query()
            ->selectRaw('fn_cek_lintas_kampus(kode_klaim) AS jenis, COUNT(*) AS total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $klaimChart = [
            'labels' => ['Internal Kampus', 'Lintas Kampus', 'Non-Mahasiswa (Umum)'],
            'values' => [
                (int) ($klaimAsalRaw['Internal Kampus'] ?? 0),
                (int) ($klaimAsalRaw['Lintas Kampus'] ?? 0),
                (int) ($klaimAsalRaw['Non-Mahasiswa (Umum)'] ?? 0),
            ],
        ];

        $startDate = Carbon::today()->subDays(13);
        $dailyCountsRaw = AuditLog::where('waktu_log', '>=', $startDate->copy()->startOfDay())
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

        return view('superadmin.dashboard', [
            'stats' => $stats,
            'kampusStats' => $kampusStats,
            'kampusChart' => $kampusChart,
            'klaimChart' => $klaimChart,
            'timelineChart' => $timelineChart,
        ]);
    }
}
