@php
    use App\Services\ImagePrivacyService;
    use App\Support\DomainKategori;
@endphp
@extends('layouts.app')

@section('title', $barang->nama_barang . ' — Detail Barang Temuan | LostFound Campus')

@section('content')
<div class="mx-auto max-w-5xl py-1 sm:py-3">
    <div class="mb-5 flex flex-wrap items-center gap-1.5 sm:gap-2 text-xs font-medium text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-blue-600">Beranda</a>
        <span>/</span>
        <a href="{{ route('kampus.show', $barang->id_kampus) }}" class="hover:text-blue-600">{{ $barang->kampus->nama_kampus }}</a>
        <span>/</span>
        <span class="text-slate-800">{{ $barang->id_barang }}</span>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="grid md:grid-cols-12">
            <!-- Blurred photo -->
            <div class="relative overflow-hidden bg-slate-100 md:col-span-5">
                <img src="{{ ImagePrivacyService::publicUrl($barang->foto_publik) }}"
                     alt="Foto disamarkan {{ $barang->nama_barang }}"
                     class="h-full min-h-[280px] w-full object-cover tk-blur-privacy">
                <div class="absolute inset-x-4 bottom-4 rounded-xl bg-slate-900/80 p-3 text-xs text-white backdrop-blur-xs">
                    <p class="font-semibold">Foto Disamarkan</p>
                    <p class="mt-0.5 text-slate-200">Foto asli hanya dilihat petugas Posko Keamanan saat verifikasi klaim.</p>
                </div>
            </div>

            <!-- Item Details -->
            <div class="p-6 sm:p-8 md:col-span-7">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                        {{ $barang->kategori_barang }}
                    </span>
                    <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ DomainKategori::statusBarangBadgeClass($barang->status_barang) }}">
                        {{ $barang->status_barang }}
                    </span>
                    @if ($barang->status_barang === 'Tersedia di Posko')
                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $barang->sisa_hari_simpan <= 5 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                            {{ $barang->sisa_hari_simpan > 0 ? "Sisa {$barang->sisa_hari_simpan} hari simpan" : 'Melewati batas simpan' }}
                        </span>
                    @endif
                </div>

                <h1 class="mt-4 font-display text-2xl font-bold text-slate-900">{{ $barang->nama_barang }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $barang->deskripsi_publik }}</p>

                <dl class="mt-6 grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kampus Penemuan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $barang->kampus->nama_kampus }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Gedung &amp; Zona</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $barang->lokasi->nama_gedung }} &bull; {{ $barang->lokasi->lantai_zona }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Posko Penyimpanan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $poskoNama }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kode Loker &amp; Waktu Lapor</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">
                            {{ $barang->loker?->kode_loker ?? '-' }} &bull; {{ $barang->waktu_lapor->format('d M Y, H:i') }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-6 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Pertanyaan Verifikasi Kepemilikan</p>
                    <p class="mt-1 text-sm font-medium text-slate-900">{{ $barang->pertanyaan_rahasia }}</p>
                </div>

                <div class="mt-6 space-y-4">
                    @if ($barang->status_barang === 'Tersedia di Posko')
                        @if (auth()->check() && ! auth()->user()->isMahasiswa())
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600">
                                Anda masuk sebagai <strong>{{ auth()->user()->role }}</strong>. Pengajuan klaim mahasiswa hanya tersedia untuk akun Mahasiswa (atau melalui Klaim Manual di Panel Admin).
                            </div>
                        @elseif ($isPenemuSendiri ?? false)
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-900">
                                <strong>Laporan Anda Sendiri:</strong> Anda adalah pelapor penemuan barang ini sehingga akun Anda tidak dapat mengajukan klaim kepemilikan atas barang tersebut.
                            </div>
                        @else
                            <a href="{{ route('klaim.create', $barang->id_barang) }}"
                               class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                                Ajukan Klaim Barang Ini (Mahasiswa)
                            </a>
                        @endif

                        <div class="rounded-2xl border border-cyan-200 bg-cyan-50/70 p-4 text-xs leading-relaxed text-cyan-950">
                            <p class="font-semibold text-cyan-900">Bukan mahasiswa?</p>
                            <p class="mt-1">
                                Datang langsung ke <strong>{{ $poskoNama }}</strong> membawa <strong>KTP/SIM asli</strong> untuk verifikasi dan pencatatan klaim oleh petugas keamanan.
                            </p>
                        </div>
                    @else
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            Barang ini saat ini berstatus <strong>{{ $barang->status_barang }}</strong> sehingga tidak dapat diajukan klaim baru.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
