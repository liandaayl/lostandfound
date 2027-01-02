@php
    use App\Services\ImagePrivacyService;
@endphp
@extends('layouts.app')

@section('title', $kampus->nama_kampus . ' | Katalog LostFound Campus')

@section('content')
<!-- Header Kampus -->
<section class="tk-glass rounded-2xl p-4 sm:p-8">
    <div>
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
                    <a href="{{ route('home') }}" class="hover:text-blue-600">Beranda</a>
                    <span>/</span>
                    <span class="text-slate-800">{{ $kampus->nama_kampus }}</span>
                </div>
                <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">{{ $kampus->nama_kampus }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $kampus->alamat_kota }} &bull; Masa simpan standar Posko: <strong>{{ $kampus->batas_simpan_hari }} hari</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        Ganti Kampus
                        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" x-cloak @click.away="open = false"
                         class="tk-dropdown-kampus absolute z-30 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-2 shadow-lg">
                        @foreach ($allKampus as $other)
                            <a href="{{ route('kampus.show', $other->id_kampus) }}"
                               class="flex items-center justify-between rounded-xl px-3 py-2 text-sm {{ $other->id_kampus === $kampus->id_kampus ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-slate-50' }}">
                                <span class="truncate">{{ $other->nama_kampus }}</span>
                                <span class="ml-2 text-xs text-slate-400">{{ $other->alamat_kota }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <a href="{{ route('temuan.create', ['kampus' => $kampus->id_kampus]) }}"
                   class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                    + Lapor Temuan
                </a>
            </div>
        </div>

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('kampus.show', $kampus->id_kampus) }}" class="mt-6 grid gap-3 sm:grid-cols-12">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="sm:col-span-6">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3.5 top-3 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                    </svg>
                    <input type="text" name="q" value="{{ $q }}"
                           placeholder="Cari nama barang, ciri-ciri, atau gedung..."
                           class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                </div>
            </div>
            <div class="sm:col-span-4">
                <select name="kategori"
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                    <option value="">Semua Kategori Barang</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" @selected($kategori === $kat)>{{ $kat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-2">
                <button type="submit"
                        class="flex-1 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                    Cari
                </button>
                @if ($q !== '' || $kategori !== '')
                    <a href="{{ route('kampus.show', ['id_kampus' => $kampus->id_kampus, 'tab' => $tab]) }}"
                       class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Two Separate Tabs -->
        <div class="tk-filter-pills mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('kampus.show', ['id_kampus' => $kampus->id_kampus, 'tab' => 'temuan', 'q' => $q, 'kategori' => $kategori]) }}"
               class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ $tab === 'temuan' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Barang Posko</span>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'temuan' ? 'bg-white/20 text-white' : 'bg-white text-slate-700' }}">
                    {{ $temuanTotal }}
                </span>
            </a>
            <a href="{{ route('kampus.show', ['id_kampus' => $kampus->id_kampus, 'tab' => 'hilang', 'q' => $q, 'kategori' => $kategori]) }}"
               class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ $tab === 'hilang' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Papan Hilang</span>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'hilang' ? 'bg-white/20 text-white' : 'bg-white text-slate-700' }}">
                    {{ $pengumumanList->total() }}
                </span>
            </a>
        </div>
    </div>
</section>

<!-- Tab Contents -->
<section class="mt-6">
    @if ($tab === 'temuan')
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-blue-100 bg-blue-50/60 px-4 py-3 text-xs text-blue-900">
            <p>
                <strong>Privasi terjaga:</strong> Foto barang temuan disamarkan demi keamanan. Pemilik sah dapat memverifikasi kepemilikan melalui pertanyaan rahasia.
            </p>
        </div>

        @if ($temuanList->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <p class="font-display text-base font-semibold text-slate-800">Tidak ada barang temuan yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci pencarian atau pilih tab Papan Pengumuman Hilang untuk memposting kehilangan.</p>
                <div class="mt-5">
                    <a href="{{ route('pengumuman.create', ['kampus' => $kampus->id_kampus]) }}"
                       class="inline-flex rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                        Pasang Pengumuman Kehilangan
                    </a>
                </div>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($temuanList as $item)
                    <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
                        <div class="relative aspect-4/3 overflow-hidden bg-slate-100">
                            <img src="{{ ImagePrivacyService::publicUrl($item->foto_publik) }}"
                                 alt="Foto disamarkan {{ $item->nama_barang }}"
                                 class="h-full w-full object-cover tk-blur-privacy">
                            <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-slate-900/80 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur-xs">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                                Foto Disamarkan
                            </span>
                            <span class="absolute right-3 top-3 inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $item->sisa_hari_simpan <= 5 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                {{ $item->sisa_hari_simpan > 0 ? "Sisa {$item->sisa_hari_simpan} hari" : 'Masa simpan habis' }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $item->kategori_barang }}
                                </span>
                                <h3 class="mt-2.5 font-display text-lg font-bold text-slate-900">{{ $item->nama_barang }}</h3>
                                <p class="mt-1.5 line-clamp-2 text-sm text-slate-600">{{ $item->deskripsi_publik }}</p>

                                <dl class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-500">
                                    <div class="flex justify-between gap-2">
                                        <dt>Lokasi Temu:</dt>
                                        <dd class="font-medium text-slate-800 text-right">{{ $item->nama_gedung }} ({{ $item->lantai_zona }})</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt>Posko &amp; Loker:</dt>
                                        <dd class="font-medium text-slate-800 text-right">{{ $item->nama_posko ?? '-' }} &bull; {{ $item->kode_loker ?? '-' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <a href="{{ route('barang.detail', $item->id_barang) }}"
                               class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                                Lihat Detail &amp; Klaim
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $temuanList->links() }}
            </div>
        @endif
    @else
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-900">
            <p>
                <strong>Papan Pengumuman Barang Hilang:</strong> Foto ditampilkan jelas oleh pelapor agar sivitas akademika dapat membantu mengenali barang yang dicari.
            </p>
            <a href="{{ route('pengumuman.create', ['kampus' => $kampus->id_kampus]) }}"
               class="rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700">
                + Buat Pengumuman Hilang
            </a>
        </div>

        @if ($pengumumanList->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <p class="font-display text-base font-semibold text-slate-800">Belum ada pengumuman barang hilang aktif</p>
                <p class="mt-1 text-sm text-slate-500">Semua pengumuman di kampus ini telah ditemukan atau belum ada laporan baru.</p>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($pengumumanList as $item)
                    <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
                        <div class="relative aspect-4/3 bg-slate-100">
                            <img src="{{ ImagePrivacyService::publicUrl($item->foto_jelas) }}"
                                 alt="{{ $item->nama_barang }}"
                                 class="h-full w-full object-cover">
                            <span class="absolute left-3 top-3 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                Foto Jelas Pelapor
                            </span>
                            <span class="absolute right-3 top-3 inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $item->tipe_pelapor === 'Umum' ? 'border-cyan-200 bg-cyan-50 text-cyan-800' : 'border-blue-200 bg-blue-50 text-blue-700' }}">
                                {{ $item->tipe_pelapor }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $item->kategori_barang }}
                                </span>
                                <h3 class="mt-2.5 font-display text-lg font-bold text-slate-900">{{ $item->nama_barang }}</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $item->deskripsi_detail }}</p>

                                <dl class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-500">
                                    <div class="flex justify-between gap-2">
                                        <dt>Perkiraan Lokasi:</dt>
                                        <dd class="font-medium text-slate-800 text-right">{{ $item->nama_gedung }} ({{ $item->lantai_zona }})</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt>Waktu Hilang:</dt>
                                        <dd class="font-medium text-slate-800 text-right">{{ \Carbon\Carbon::parse($item->perkiraan_waktu_hilang)->format('d M Y H:i') }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt>Pelapor:</dt>
                                        <dd class="font-medium text-slate-800 text-right">{{ $item->nama_pelapor }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt>Kontak:</dt>
                                        <dd class="font-semibold text-blue-700 text-right">{{ $item->kontak_pelapor }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <a href="{{ route('temuan.create', ['kampus' => $kampus->id_kampus]) }}"
                               class="mt-5 inline-flex w-full items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                                Saya Menemukan Barang Ini
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $pengumumanList->links() }}
            </div>
        @endif
    @endif
</section>
@endsection
