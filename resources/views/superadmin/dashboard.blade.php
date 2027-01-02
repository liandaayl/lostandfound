@extends('layouts.panel')

@section('title', 'Statistik Aktivitas | LostFound Campus')
@section('header', 'Statistik Aktivitas')

@section('content')
<div class="space-y-6">
    <!-- Top Row: Aktivitas Sistem + Lokasi Kampus Aktif -->
    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left Column: Statistik Aktivitas Sistem -->
        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-5 flex flex-col justify-between">
            <div>
                <h2 class="font-display text-xl font-bold text-slate-900">Ringkasan Aktivitas</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Pemantauan aktivitas pelaporan, klaim, dan loker seluruh jaringan.
                </p>

                <div class="mt-5 divide-y divide-slate-100">
                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Barang di Posko</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">
                                {{ $stats['total_tersedia'] }} <span class="text-sm font-medium text-slate-500">dari {{ $stats['total_barang'] }}</span>
                            </p>
                        </div>
                        <span class="shrink-0 text-xs font-semibold text-emerald-700">{{ $stats['total_selesai'] }} selesai</span>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Tingkat Pengembalian</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">{{ $stats['rasio_kembali'] }}%</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-medium text-blue-700">
                            <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                            Terselesaikan
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Klaim Lintas Kampus</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">{{ $stats['total_lintas_kampus'] }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold text-violet-700">
                            <span class="h-2 w-2 rounded-full" style="background-color: #7C3AED;"></span>
                            Antar kampus
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Pengumuman Hilang Aktif</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">{{ $stats['total_pengumuman_aktif'] }}</p>
                        </div>
                        <span class="shrink-0 text-xs font-semibold text-amber-700">Sedang dicari</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs">
                <span class="min-w-0 text-slate-600">Loker tersedia / total &bull; {{ $stats['total_mahasiswa'] }} mahasiswa</span>
                <span class="shrink-0 font-display text-base font-bold text-emerald-700">{{ $stats['total_loker_kosong'] }}/{{ $stats['total_loker'] }}</span>
            </div>
        </section>

        <!-- Right Column: Tanda Aktif Lokasi Tiap Kampus -->
        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-7 flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="font-display text-xl font-bold text-slate-900">Status Lokasi Kampus</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Tanda aktif layanan posko dan titik pelaporan di setiap lokasi kampus.</p>
                    </div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                        <span class="tk-live-dot h-2 w-2 rounded-full bg-emerald-600"></span>
                        {{ $kampusStats->count() }} Lokasi Aktif
                    </span>
                </div>

                @if ($kampusStats->isEmpty())
                    <div class="mt-6 rounded-xl border border-dashed border-slate-200 p-10 text-center text-xs text-slate-500">
                        Belum ada lokasi kampus yang terdaftar.
                    </div>
                @else
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($kampusStats as $k)
                            <div class="tk-card flex items-center justify-between gap-3 rounded-2xl p-4">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                        <span class="tk-live-dot h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-900">{{ $k->nama_kampus }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $k->alamat_kota }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    Aktif
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    <!-- Bottom Charts: 14-Day Activity Pill-Bars & Claim Proportion -->
    <div class="grid gap-6 lg:grid-cols-12">
        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">Aktivitas Sistem (14 Hari Terakhir)</p>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="font-display text-3xl font-bold text-slate-900">{{ $timelineChart['total'] }}</span>
                        <span class="text-xs font-semibold text-blue-600">kejadian tercatat</span>
                    </div>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                        Hari aktif
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full" style="background-color: #CBD5E1;"></span>
                        Tanpa aktivitas
                    </span>
                </div>
            </div>
            <div class="mt-4" style="position: relative; height: 220px;">
                <canvas id="superAdminTimelineChart"></canvas>
            </div>
        </section>

        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-4">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Asal Pengajuan Klaim</h2>
                <p class="text-xs text-slate-500">Proporsi internal, lintas kampus, dan umum.</p>
            </div>
            <div class="mt-4" style="position: relative; height: 220px;">
                @if (array_sum($klaimChart['values']) === 0)
                    <div class="flex h-full items-center justify-center text-xs text-slate-400">
                        Belum ada pengajuan klaim yang tercatat.
                    </div>
                @else
                    <canvas id="superAdminKlaimChart"></canvas>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#64748B';

    const timelineData = @json($timelineChart);
    const klaimData = @json($klaimChart);

    const tlCtx = document.getElementById('superAdminTimelineChart');
    if (tlCtx) {
        const displayValues = timelineData.values.map(v => v === 0 ? 0.18 : v);
        const barColors = timelineData.values.map(v => v > 0 ? '#2563EB' : '#E2E8F0');

        new Chart(tlCtx, {
            type: 'bar',
            data: {
                labels: timelineData.labels,
                datasets: [{
                    label: 'Aktivitas',
                    data: displayValues,
                    backgroundColor: barColors,
                    borderRadius: 999,
                    borderSkipped: false,
                    barPercentage: 0.55,
                    categoryPercentage: 0.82
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const realVal = timelineData.values[ctx.dataIndex] ?? 0;
                                return ' ' + realVal + ' aktivitas';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            callback: function (value) {
                                return Number.isInteger(value) ? value : '';
                            }
                        },
                        grid: { color: '#F1F5F9' },
                        border: { display: false }
                    },
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }

    const klCtx = document.getElementById('superAdminKlaimChart');
    if (klCtx) {
        new Chart(klCtx, {
            type: 'doughnut',
            data: {
                labels: klaimData.labels,
                datasets: [{
                    data: klaimData.values,
                    backgroundColor: ['#2563EB', '#7C3AED', '#0891B2'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, padding: 12, font: { size: 11 } }
                    }
                }
            }
        });
    }
});
</script>
@endpush
