@php
    use App\Support\DomainKategori;
@endphp
@extends('layouts.panel')

@section('title', 'Dashboard Admin Posko | LostFound Campus')
@section('header', 'Operasional Posko')

@section('content')
<div class="space-y-6">
    <!-- Top 3-Column Living Dashboard Grid -->
    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left Column: Metric Summary Rail -->
        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-4 flex flex-col justify-between">
            <div>
                <h2 class="font-display text-2xl font-bold text-slate-900">Kondisi Posko</h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $kpi['loker_kosong'] }} dari {{ $totalLoker }} loker siap menerima titipan baru.
                </p>

                <div class="mt-6 divide-y divide-slate-100">
                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Barang di Posko</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">
                                {{ $kpi['barang_di_posko'] }} <span class="text-sm font-medium text-slate-500">unit</span>
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-medium text-emerald-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                            Tersedia &amp; klaim
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Antrean Penitipan</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">
                                {{ $kpi['antrean_titip'] }} <span class="text-sm font-medium text-slate-500">barang</span>
                            </p>
                        </div>
                        <a href="{{ route('admin.serah-terima.tahap1') }}" class="shrink-0 text-xs font-semibold text-blue-600 hover:underline">
                            Proses Tahap 1 &rarr;
                        </a>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Klaim Menunggu</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">
                                {{ $kpi['klaim_menunggu'] }} <span class="text-sm font-medium text-slate-500">berkas</span>
                            </p>
                        </div>
                        <a href="{{ route('admin.klaim.index', ['status' => 'Menunggu Verifikasi']) }}" class="shrink-0 text-xs font-semibold text-blue-600 hover:underline">
                            Verifikasi &rarr;
                        </a>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Laporan Hilang Aktif</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">
                                {{ $kpi['hilang_aktif'] }} <span class="text-sm font-medium text-slate-500">dicari</span>
                            </p>
                        </div>
                        <a href="{{ route('admin.pengumuman-umum.create') }}" class="shrink-0 text-xs font-semibold text-blue-600 hover:underline">
                            Lihat &rarr;
                        </a>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Mendekati Retensi</p>
                            <p class="mt-0.5 font-display text-2xl font-bold text-slate-900">
                                {{ $kpi['mendekati_retensi'] }} <span class="text-sm font-medium text-slate-500">&le; 5 hari</span>
                            </p>
                        </div>
                        <a href="{{ route('admin.retensi.index') }}" class="shrink-0 text-xs font-semibold text-slate-600 hover:text-blue-600">
                            Cek retensi &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs">
                <span class="min-w-0 text-slate-600">Barang berhasil kembali</span>
                <span class="shrink-0 font-display text-base font-bold text-emerald-700">{{ $kpi['selesai'] }} unit</span>
            </div>
        </section>

        <!-- Center Hero: Interactive Locker Cabinet Visual -->
        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-4 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-600">Lemari Posko Live</p>
                    <h2 class="mt-0.5 font-display text-lg font-bold text-slate-900">
                        {{ $persenLokerTerisi }}% Terisi
                    </h2>
                </div>
                <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700 shadow-sm">
                    {{ $lokerTerisi }} / {{ $totalLoker }} loker
                </span>
            </div>

            <!-- Visual Locker Slots -->
            <div class="my-5 rounded-2xl border border-slate-200 bg-slate-50 p-3.5">
                @if ($lokerList->isEmpty())
                    <div class="py-10 text-center text-xs text-slate-500">
                        Belum ada loker terdaftar.
                        <a href="{{ route('admin.master.loker.index') }}" class="mt-2 block font-semibold text-blue-600 hover:underline">+ Tambah Loker</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach ($lokerList->take(6) as $loker)
                            @php
                                $barangDiLoker = $loker->barangTemuan->first();
                                $isTerisi = $loker->status_loker === 'Terisi';
                                $isKlaim = $barangDiLoker && $barangDiLoker->status_barang === 'Dalam Klaim';
                            @endphp
                            <a href="{{ $isKlaim ? route('admin.klaim.index', ['status' => 'Menunggu Verifikasi']) : ($isTerisi ? route('admin.retensi.index') : route('admin.serah-terima.tahap1')) }}"
                               class="group rounded-xl border p-3 transition hover:-translate-y-0.5 hover:shadow-sm {{ $isTerisi ? 'border-blue-200 bg-white' : 'border-emerald-200 bg-emerald-50/50' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-bold {{ $isTerisi ? 'text-blue-700' : 'text-emerald-800' }}">
                                        {{ $loker->kode_loker }}
                                    </span>
                                    <span class="h-2 w-2 rounded-full {{ $isKlaim ? 'bg-amber-600' : ($isTerisi ? 'bg-blue-600' : 'bg-emerald-600') }}"></span>
                                </div>
                                <p class="mt-2 truncate text-xs font-semibold text-slate-900">
                                    {{ $barangDiLoker ? $barangDiLoker->nama_barang : 'Loker Kosong' }}
                                </p>
                                <p class="mt-0.5 truncate text-[11px] {{ $isKlaim ? 'text-amber-700 font-medium' : ($isTerisi ? 'text-slate-500' : 'text-emerald-700') }}">
                                    {{ $barangDiLoker ? $barangDiLoker->status_barang : 'Siap ditempati' }}
                                </p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Bottom Live Flow Pill -->
            <div class="flex items-center justify-between gap-3 rounded-2xl border border-blue-100 bg-white px-4 py-3 shadow-sm">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-bold text-slate-900">{{ $kpi['loker_kosong'] }} Loker Tersedia</p>
                        <p class="text-[11px] text-slate-500">{{ $kpi['klaim_menunggu'] }} klaim aktif &bull; {{ $kpi['antrean_titip'] }} menunggu titip</p>
                    </div>
                </div>
                <a href="{{ route('admin.serah-terima.tahap1') }}"
                   class="rounded-xl bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                    Terima
                </a>
            </div>
        </section>

        <!-- Right Column: Posko Cards & Top Categories with Tactile Tracks -->
        <section class="lg:col-span-4 flex flex-col gap-4">
            <div class="flex items-center justify-between px-1">
                <h2 class="font-display text-lg font-bold text-slate-900">Posko &amp; Kategori</h2>
                <a href="{{ route('admin.master.loker.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    + Loker
                </a>
            </div>

            @forelse ($poskoList->take(2) as $posko)
                @php
                    $pctPosko = $posko->loker_count > 0 ? (int) round(($posko->loker_terisi_count / $posko->loker_count) * 100) : 0;
                @endphp
                <div class="tk-card rounded-2xl p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-900">{{ $posko->nama_posko }}</p>
                            <p class="text-xs text-slate-500">{{ $posko->loker_kosong_count }} kosong dari {{ $posko->loker_count }} loker</p>
                        </div>
                        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">
                            {{ $pctPosko }}%
                        </span>
                    </div>
                    <div class="mt-3 flex items-center gap-3">
                        <div class="tk-track flex-1">
                            <div class="tk-track-fill bg-blue-600" style="width: {{ $pctPosko }}%;"></div>
                        </div>
                        <span class="text-xs font-semibold text-slate-600">{{ $posko->loker_terisi_count }}/{{ $posko->loker_count }}</span>
                    </div>
                </div>
            @empty
                <div class="tk-card rounded-2xl p-4 text-xs text-slate-500">
                    Belum ada posko keamanan terdaftar.
                </div>
            @endforelse

            <!-- Top 3 Categories Card -->
            <div class="tk-card flex-1 rounded-2xl p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kategori Paling Sering</p>
                <div class="mt-3.5 space-y-3.5">
                    @foreach ($topKategori as $kat)
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-800">{{ $kat['nama'] }}</span>
                                <span class="font-mono font-bold text-slate-900">{{ $kat['jumlah'] }} <span class="text-slate-400 font-normal">({{ $kat['persen'] }}%)</span></span>
                            </div>
                            <div class="tk-track mt-1.5">
                                <div class="tk-track-fill bg-emerald-600" style="width: {{ $kat['persen'] }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <!-- Bottom Wide Chart Panel: 14-Day Pill Timeline + Status Doughnut -->
    <div class="grid gap-6 lg:grid-cols-12">
        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">Aktivitas Posko (14 Hari Terakhir)</p>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="font-display text-3xl font-bold text-slate-900">{{ $timelineChart['total'] }}</span>
                        <span class="text-xs font-semibold text-blue-600">transaksi tercatat</span>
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
                <canvas id="adminTimelineChart"></canvas>
            </div>
        </section>

        <section class="tk-glass rounded-2xl p-4 sm:p-6 lg:col-span-4">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Komposisi Status Barang</h2>
                <p class="text-xs text-slate-500">Distribusi status penanganan barang temuan.</p>
            </div>
            <div class="mt-4" style="position: relative; height: 220px;">
                @if (array_sum($statusChart['values']) === 0)
                    <div class="flex h-full items-center justify-center text-xs text-slate-400">
                        Belum ada data barang temuan.
                    </div>
                @else
                    <canvas id="adminStatusChart"></canvas>
                @endif
            </div>
        </section>
    </div>

    <!-- Bottom Action Queues -->
    <div class="grid gap-6 lg:grid-cols-12">
        <section class="tk-card flex flex-col rounded-2xl p-4 sm:p-6 lg:col-span-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-slate-900">Klaim Menunggu Verifikasi</h2>
                    <p class="text-xs text-slate-500">Pengajuan terbaru yang perlu diperiksa petugas posko.</p>
                </div>
                <a href="{{ route('admin.klaim.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Semua &rarr;</a>
            </div>

            @if ($pendingKlaim->isEmpty())
                <div class="mt-4 flex flex-1 items-center justify-center rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Tidak ada klaim yang menunggu verifikasi saat ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($pendingKlaim as $kl)
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-600">{{ $kl->kode_klaim }}</span>
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ DomainKategori::integrasiBadgeClass($kl->status_integrasi) }}">
                                        {{ $kl->status_integrasi }}
                                    </span>
                                </div>
                                <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $kl->barangTemuan?->nama_barang }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $kl->tipe_pengklaim === 'UMUM' ? $kl->nama_pengklaim_umum : $kl->pengguna?->nama_lengkap }}
                                    &bull; {{ $kl->waktu_klaim->format('d M H:i') }}
                                </p>
                            </div>
                            <a href="{{ route('admin.klaim.index', ['status' => 'Menunggu Verifikasi']) }}"
                               class="shrink-0 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Periksa
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="tk-card flex flex-col rounded-2xl p-4 sm:p-6 lg:col-span-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-slate-900">Aktivitas Posko Terakhir</h2>
                    <p class="text-xs text-slate-500">Riwayat penitipan, verifikasi klaim, dan retensi barang.</p>
                </div>
                <a href="{{ route('admin.audit-log.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat Semua &rarr;</a>
            </div>

            @if ($recentLogs->isEmpty())
                <div class="mt-4 flex flex-1 items-center justify-center rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Belum ada catatan aktivitas pada kampus ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($recentLogs as $log)
                        <div class="py-3.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-800">
                                    {{ $log->jenis_aksi }}
                                </span>
                                <span class="text-slate-500">{{ $log->waktu_log->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="mt-1.5 line-clamp-2 leading-relaxed text-slate-700">{{ $log->keterangan_log }}</p>
                            <p class="mt-1 text-[11px] text-slate-500">
                                {{ $log->id_barang }} ({{ $log->barangTemuan?->nama_barang }})
                                &bull; {{ $log->aktor?->nama_lengkap ?? 'Sistem' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <!-- Laporan Barang Hilang Mahasiswa & Tamu di Kampus Ini -->
    <section class="tk-card rounded-2xl p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Laporan Barang Hilang Terbaru</h2>
                <p class="text-xs text-slate-500">Pengumuman kehilangan yang diunggah mahasiswa atau tamu pada kampus Anda.</p>
            </div>
            <a href="{{ route('admin.pengumuman-umum.create') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Kelola Semua &rarr;</a>
        </div>

        @if ($recentHilang->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                Belum ada laporan kehilangan aktif pada kampus ini.
            </div>
        @else
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($recentHilang as $hl)
                    <a href="{{ route('admin.pengumuman-umum.create', ['status' => 'Dicari']) }}"
                       class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-blue-300 hover:shadow-md">
                        <img src="{{ \App\Services\ImagePrivacyService::publicUrl($hl->foto_jelas) }}" alt="{{ $hl->nama_barang }}"
                             class="h-14 w-14 shrink-0 rounded-xl object-cover bg-slate-100">
                        <div class="min-w-0 flex-1 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $hl->id_pengguna ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-cyan-200 bg-cyan-50 text-cyan-800' }}">
                                    {{ $hl->id_pengguna ? 'Mahasiswa' : 'Umum' }}
                                </span>
                                <span class="text-[11px] text-slate-500">{{ $hl->waktu_posting->format('d M') }}</span>
                            </div>
                            <p class="mt-1 truncate text-sm font-bold text-slate-900">{{ $hl->nama_barang }}</p>
                            <p class="truncate text-slate-500">{{ $hl->pengguna?->nama_lengkap ?? $hl->nama_pelapor_umum }} &bull; {{ $hl->lokasi?->nama_gedung ?? '-' }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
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

    const timelineData = @json($timelineChart);
    const statusData = @json($statusChart);

    const tlCtx = document.getElementById('adminTimelineChart');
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

    const stCtx = document.getElementById('adminStatusChart');
    if (stCtx) {
        new Chart(stCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.labels,
                datasets: [{
                    data: statusData.values,
                    backgroundColor: ['#F59E0B', '#10B981', '#2563EB', '#64748B', '#0891B2'],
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
                        labels: {
                            boxWidth: 10,
                            padding: 12,
                            font: { size: 11 }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
