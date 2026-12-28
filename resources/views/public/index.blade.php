@php
    use App\Services\ImagePrivacyService;
@endphp
@extends('layouts.app')

@section('title', 'LostFound Campus | Layanan Barang Hilang & Temuan Kampus')

@section('content')
<div class="space-y-6">
    <!-- Hero Section -->
    <section class="tk-glass rounded-2xl p-6 sm:p-8 lg:p-8">
        <div class="grid items-center gap-10 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <h1 class="font-display text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl lg:text-5xl" style="line-height: 1.15;">
                    Kehilangan Barang di Kampus?<br>
                    <span class="text-blue-600">Kami Bantu Menemukannya</span>
                </h1>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600">
                    Sudah mencari ke setiap sudut kampus? Laporkan barang temuan, pasang pengumuman kehilangan, atau telusuri barang di posko dalam hitungan menit.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ route('temuan.create') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-200">
                        Lapor Temuan
                    </a>
                    <a href="#papan-publik"
                       class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                        Lihat Barang Posko
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="mx-auto max-w-lg">
                    <img src="{{ asset('img/hero-search.svg') }}"
                         alt="Ilustrasi pencarian barang hilang dan temuan di kampus"
                         class="w-full h-auto">
                </div>
            </div>
        </div>
    </section>

    <!-- Ringkasan Live -->
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="tk-card rounded-2xl p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-slate-500">Barang di Posko</p>
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-slate-900">{{ $stats['total_tersedia'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Siap dicocokkan &amp; diklaim</p>
        </div>

        <div class="tk-card rounded-2xl p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-slate-500">Papan Pengumuman Hilang</p>
                <span class="h-2.5 w-2.5 rounded-full bg-amber-600"></span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-slate-900">{{ $stats['total_pengumuman'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Sedang dicari pemilik</p>
        </div>

        <div class="tk-card rounded-2xl p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-slate-500">Berhasil Dikembalikan</p>
                <span class="h-2.5 w-2.5 rounded-full bg-blue-600"></span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold text-slate-900">{{ $stats['total_selesai'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['total_lintas_kampus'] }} klaim lintas kampus</p>
        </div>

        <div class="tk-card rounded-2xl p-5 flex flex-col justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">Kehilangan Sesuatu?</p>
                <p class="mt-1 text-sm font-bold text-slate-900">Pasang pengumuman aktif</p>
            </div>
            <a href="{{ route('pengumuman.create') }}"
               class="mt-3 inline-flex items-center justify-center rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-700">
                + Lapor Barang Hilang
            </a>
        </div>
    </section>

    <!-- Row 1: Barang di Posko & Papan Pengumuman Barang Hilang -->
    <section id="papan-publik" class="grid gap-6 lg:grid-cols-12">
        <!-- Barang yang Ada di Posko -->
        <div class="tk-glass rounded-2xl p-6 lg:col-span-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="font-display text-lg font-bold text-slate-900">Barang di Posko</h2>
                        <p class="text-xs text-slate-500">Barang temuan tersimpan di posko dan siap diklaim.</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                        {{ $stats['total_tersedia'] }} tersedia
                    </span>
                </div>

                @if ($recentTemuan->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                        Belum ada barang temuan yang tersedia di posko saat ini.
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($recentTemuan as $item)
                            <a href="{{ route('barang.detail', $item->id_barang) }}"
                               class="flex items-center gap-3.5 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-blue-300 hover:shadow-md">
                                <div class="relative h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                                    <img src="{{ ImagePrivacyService::publicUrl($item->foto_publik) }}"
                                         alt="Foto disamarkan {{ $item->nama_barang }}"
                                         class="h-full w-full object-cover">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $item->kategori_barang }}</span>
                                        <span class="text-[11px] font-semibold {{ $item->sisa_hari_simpan <= 5 ? 'text-amber-700' : 'text-emerald-700' }}">
                                            Sisa {{ $item->sisa_hari_simpan }} hari
                                        </span>
                                    </div>
                                    <p class="mt-1 truncate text-sm font-bold text-slate-900">{{ $item->nama_barang }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $item->nama_kampus }} &bull; {{ $item->nama_gedung }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-semibold text-blue-600">&rarr;</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Papan Pengumuman Barang Hilang -->
        <div class="tk-glass rounded-2xl p-6 lg:col-span-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="font-display text-lg font-bold text-slate-900">Papan Pengumuman Barang Hilang</h2>
                        <p class="text-xs text-slate-500">Bantu laporkan jika Anda melihat barang berikut.</p>
                    </div>
                    <a href="{{ route('pengumuman.create') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                        + Lapor Hilang
                    </a>
                </div>

                @if ($recentHilang->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                        Belum ada pengumuman barang hilang aktif saat ini.
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($recentHilang as $item)
                            <a href="{{ route('kampus.show', ['id_kampus' => $item->id_kampus, 'tab' => 'hilang']) }}"
                               class="flex items-center gap-3.5 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-blue-300 hover:shadow-md">
                                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                                    <img src="{{ ImagePrivacyService::publicUrl($item->foto_jelas) }}"
                                         alt="{{ $item->nama_barang }}"
                                         class="h-full w-full object-cover">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Dicari</span>
                                        <span class="text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($item->perkiraan_waktu_hilang)->format('d M Y') }}</span>
                                    </div>
                                    <p class="mt-1 truncate text-sm font-bold text-slate-900">{{ $item->nama_barang }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $item->nama_kampus }} &bull; {{ $item->nama_gedung }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-semibold text-blue-600">&rarr;</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- Row 2: Visualisasi Kategori (Chart.js) & Cara Kerja -->
    <section class="grid gap-6 lg:grid-cols-12">
        <div class="tk-glass rounded-2xl p-6 lg:col-span-7">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Sebaran Kategori Barang Temuan</h2>
                <p class="text-xs text-slate-500">Statistik jenis barang yang ditangani seluruh posko kampus.</p>
            </div>
            <div class="mt-4" style="position: relative; height: 220px;">
                <canvas id="publicKategoriChart"></canvas>
            </div>
        </div>

        <div class="tk-card rounded-2xl p-6 lg:col-span-5 flex flex-col justify-between">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Cara Kerja LostFound Campus</h2>
                <p class="text-xs text-slate-500">Alur ringkas dari penemuan hingga pengembalian barang.</p>

                <div class="mt-5 space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">1</span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Cari atau Laporkan</p>
                            <p class="text-xs text-slate-600">Telusuri barang di posko dan papan kehilangan, atau kirim laporan temuan.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">2</span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Verifikasi Kepemilikan</p>
                            <p class="text-xs text-slate-600">Jawab pertanyaan rahasia secara online bagi mahasiswa, atau bawa KTP/SIM langsung ke posko bagi tamu.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white">3</span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Ambil di Posko Keamanan</p>
                            <p class="text-xs text-slate-600">Setelah klaim disetujui petugas, barang dapat diambil langsung di loker posko kampus terkait.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#64748B';

    const katData = @json($kategoriChart);
    const ctx = document.getElementById('publicKategoriChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: katData.labels,
                datasets: [{
                    label: 'Jumlah Barang',
                    data: katData.values,
                    backgroundColor: '#2563EB',
                    borderRadius: 999,
                    borderSkipped: false,
                    barThickness: 18
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#F1F5F9' },
                        border: { display: false }
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }
});
</script>
@endpush
