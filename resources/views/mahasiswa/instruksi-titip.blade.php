@extends('layouts.app')

@section('title', 'Instruksi Penitipan Posko — LostFound Campus')

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex items-center gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </span>
            <div>
                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                    Status: {{ $barang->status_barang }}
                </span>
                <h1 class="mt-1 font-display text-2xl font-bold text-slate-900">Instruksi Penitipan ke Posko</h1>
            </div>
        </div>

        <p class="mt-4 text-sm leading-relaxed text-slate-600">
            Laporan barang temuan <strong>{{ $barang->nama_barang }}</strong> (<span class="font-mono text-slate-800">{{ $barang->id_barang }}</span>) telah tersimpan. Agar barang tampil di katalog publik dan aman disimpan, silakan serahkan fisik barang ke Posko Keamanan kampus lokasi penemuan.
        </p>

        <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tujuan Penitipan</p>
            <p class="mt-1 font-bold text-slate-900">{{ $barang->kampus->nama_kampus }}</p>
            <p class="text-xs text-slate-600">Lokasi temu: {{ $barang->lokasi->nama_gedung }} ({{ $barang->lokasi->lantai_zona }})</p>

            @if ($poskoList->isNotEmpty())
                <div class="mt-3 border-t border-slate-200 pt-3">
                    <p class="text-xs font-medium text-slate-600">Daftar Posko Keamanan yang tersedia:</p>
                    <ul class="mt-1.5 space-y-1">
                        @foreach ($poskoList as $posko)
                            <li class="flex items-center gap-2 text-sm font-semibold text-blue-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                                {{ $posko->nama_posko }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="mt-6 rounded-2xl border border-blue-100 bg-blue-50/70 p-4 text-xs leading-relaxed text-blue-900">
            <strong>Tunjukkan kode barang <code class="rounded bg-white px-1.5 py-0.5 font-mono font-bold text-blue-950">{{ $barang->id_barang }}</code></strong> kepada petugas keamanan di posko. Petugas akan melakukan Serah Terima Tahap 1, menempatkan barang ke loker, dan mengubah statusnya menjadi <em>Tersedia di Posko</em>.
        </div>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <a href="{{ route('kampus.show', $barang->id_kampus) }}"
               class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Lihat Katalog Kampus
            </a>
            <a href="{{ route('mahasiswa.aktivitas', ['tab' => 'temuan']) }}"
               class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Pantau di Aktivitas Saya
            </a>
        </div>
    </div>
</div>
@endsection
