@php
    use App\Services\ImagePrivacyService;
    use App\Support\DomainKategori;
@endphp
@extends('layouts.app')

@section('title', 'Aktivitas Saya | LostFound Campus')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-bold text-slate-900 sm:text-3xl">Aktivitas Saya</h1>
        <p class="mt-1 text-sm text-slate-600">
            Pantau riwayat laporan barang temuan, progres pengajuan klaim, dan pengumuman kehilangan Anda.
        </p>
    </div>

    <!-- Tabs -->
    <div class="tk-filter-pills mt-6 flex flex-wrap gap-2 border-b border-slate-200 pb-4">
        <a href="{{ route('mahasiswa.aktivitas', ['tab' => 'temuan']) }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ $tab === 'temuan' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <span>Laporan Temuan</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'temuan' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $temuanList->count() }}</span>
        </a>
        <a href="{{ route('mahasiswa.aktivitas', ['tab' => 'klaim']) }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ $tab === 'klaim' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <span>Klaim Saya</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'klaim' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $klaimList->count() }}</span>
        </a>
        <a href="{{ route('mahasiswa.aktivitas', ['tab' => 'pengumuman']) }}"
           class="tk-pill-span-2 inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ $tab === 'pengumuman' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <span>Pengumuman Hilang</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'pengumuman' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $pengumumanList->count() }}</span>
        </a>
    </div>

    <!-- Tab Panels -->
    <div class="mt-6">
        @if ($tab === 'temuan')
            @if ($temuanList->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">
                    Anda belum pernah melaporkan barang temuan.
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($temuanList as $item)
                        <div class="tk-responsive-row rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm">
                            <div class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                                <img src="{{ ImagePrivacyService::publicUrl($item->foto_publik) }}" alt="{{ $item->nama_barang }}"
                                     class="h-full w-full object-cover tk-blur-privacy">
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-500">{{ $item->id_barang }}</span>
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ DomainKategori::statusBarangBadgeClass($item->status_barang) }}">
                                        {{ $item->status_barang }}
                                    </span>
                                </div>
                                <h3 class="mt-1.5 font-display text-base font-bold text-slate-900">{{ $item->nama_barang }}</h3>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $item->kampus->nama_kampus }} &bull; {{ $item->lokasi->nama_gedung }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Posko/Loker: <strong>{{ $item->loker?->posko?->nama_posko ?? 'Menunggu Penitipan Posko' }}</strong>
                                    @if ($item->loker)
                                        (Loker {{ $item->loker->kode_loker }})
                                    @endif
                                </p>
                                @if ($item->status_barang === 'Menunggu Titip')
                                    <a href="{{ route('temuan.instruksi', $item->id_barang) }}"
                                       class="mt-2 inline-block text-xs font-semibold text-blue-600 hover:text-blue-700">
                                        Lihat Instruksi Penitipan &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @elseif ($tab === 'klaim')
            @if ($klaimList->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">
                    Anda belum pernah mengajukan klaim barang temuan.
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($klaimList as $klaim)
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm">
                            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                                <div class="tk-responsive-row">
                                    <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                                        <img src="{{ ImagePrivacyService::publicUrl($klaim->barangTemuan->foto_publik) }}"
                                             alt="{{ $klaim->barangTemuan->nama_barang }}"
                                             class="h-full w-full object-cover tk-blur-privacy">
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-semibold text-slate-500">{{ $klaim->kode_klaim }}</span>
                                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ DomainKategori::integrasiBadgeClass($klaim->status_integrasi) }}">
                                                {{ $klaim->status_integrasi }}
                                            </span>
                                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ DomainKategori::statusKlaimBadgeClass($klaim->status_klaim) }}">
                                                {{ $klaim->status_klaim }}
                                            </span>
                                        </div>
                                        <h3 class="mt-1.5 font-display text-lg font-bold text-slate-900">{{ $klaim->barangTemuan->nama_barang }}</h3>
                                        <p class="text-xs text-slate-600">
                                            Lokasi: {{ $klaim->barangTemuan->kampus->nama_kampus }} &bull; Posko: {{ $klaim->barangTemuan->loker?->posko?->nama_posko ?? '-' }} (Loker {{ $klaim->barangTemuan->loker?->kode_loker ?? '-' }})
                                        </p>
                                        <p class="mt-2 text-xs text-slate-500">
                                            Jawaban Anda: <span class="text-slate-700">"{{ $klaim->jawaban_pengklaim }}"</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="text-left sm:text-right text-xs text-slate-500">
                                    <p>Diajukan: {{ $klaim->waktu_klaim->format('d M Y, H:i') }}</p>
                                    @if ($klaim->adminVerifikator)
                                        <p class="mt-1">Verifikator: {{ $klaim->adminVerifikator->nama_lengkap }}</p>
                                    @endif
                                </div>
                            </div>

                            @if ($klaim->status_klaim === 'Disetujui' && ! $klaim->serahTerima)
                                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-900">
                                    <strong>Klaim Disetujui!</strong> Silakan datang ke <strong>{{ $klaim->barangTemuan->loker?->posko?->nama_posko ?? 'Posko Keamanan' }}</strong> membawa KTM asli dan tunjukkan kode klaim <code class="rounded bg-white px-1.5 py-0.5 font-mono font-bold">{{ $klaim->kode_klaim }}</code> untuk pengambilan barang di posko.
                                </div>
                            @elseif ($klaim->serahTerima)
                                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-700">
                                    <strong>Serah Terima Selesai ({{ $klaim->serahTerima->id_serah_terima }})</strong> pada {{ $klaim->serahTerima->waktu_serah_terima->format('d M Y, H:i') }} &mdash; {{ $klaim->serahTerima->catatan_berita_acara }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        @else
            @if ($pengumumanList->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">
                    Anda belum pernah memposting pengumuman barang hilang.
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($pengumumanList as $item)
                        <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm">
                            <div class="tk-responsive-row">
                                <img src="{{ ImagePrivacyService::publicUrl($item->foto_jelas) }}" alt="{{ $item->nama_barang }}"
                                     class="h-24 w-24 shrink-0 rounded-xl object-cover bg-slate-100">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-xs font-semibold text-slate-500">{{ $item->id_pengumuman }}</span>
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $item->status_pengumuman === 'Dicari' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                            {{ $item->status_pengumuman }}
                                        </span>
                                    </div>
                                    <h3 class="mt-1.5 font-display text-base font-bold text-slate-900">{{ $item->nama_barang }}</h3>
                                    <p class="mt-0.5 text-xs text-slate-600">{{ $item->kampus->nama_kampus }} &bull; {{ $item->lokasi->nama_gedung }}</p>
                                    <p class="mt-1.5 line-clamp-2 text-xs text-slate-600">{{ $item->deskripsi_detail }}</p>
                                </div>
                            </div>

                            @if ($item->status_pengumuman === 'Dicari')
                                <form method="POST" action="{{ route('pengumuman.selesai', $item->id_pengumuman) }}" class="mt-4 border-t border-slate-100 pt-3 text-right">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                        Tandai Sudah Ditemukan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
