@php
    use App\Services\ImagePrivacyService;
@endphp
@extends('layouts.panel')

@section('title', 'Pengumuman Umum | LostFound Campus')
@section('header', 'Bantuan Pengumuman Kehilangan Tamu / Umum')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-6">
        <h2 class="font-display text-lg font-bold text-slate-900">Input Pengumuman Milik Tamu</h2>
        <p class="mt-1 text-xs text-slate-500">Bantu tamu atau pengunjung umum mempublikasikan laporan barang hilang.</p>

        <form method="POST" action="{{ route('admin.pengumuman-umum.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nama Pelapor (Umum)</label>
                    <input type="text" name="nama_pelapor_umum" value="{{ old('nama_pelapor_umum') }}" required maxlength="120"
                           placeholder="Contoh: Ibu Rahma (Orang Tua)"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Kontak Pelapor</label>
                    <input type="text" name="kontak_pelapor" value="{{ old('kontak_pelapor') }}" required maxlength="30"
                           placeholder="08123456789"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nama Barang</label>
                    <input type="text" name="nama_barang" value="{{ old('nama_barang') }}" required maxlength="120"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Kategori</label>
                    <select name="kategori_barang" required class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}" @selected(old('kategori_barang') === $kat)>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Gedung / Lokasi Hilang</label>
                    <select name="id_lokasi" required class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        <option value="">-- Pilih Lokasi --</option>
                        @foreach ($lokasiList as $lok)
                            <option value="{{ $lok->id_lokasi }}" @selected(old('id_lokasi') === $lok->id_lokasi)>
                                {{ $lok->nama_gedung }} — {{ $lok->lantai_zona }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Perkiraan Waktu Hilang</label>
                    <input type="datetime-local" name="perkiraan_waktu_hilang"
                           value="{{ old('perkiraan_waktu_hilang', now()->format('Y-m-d\TH:i')) }}"
                           max="{{ now()->format('Y-m-d\TH:i') }}" required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Deskripsi Detail</label>
                <textarea name="deskripsi_detail" rows="3" required class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('deskripsi_detail') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Foto Jelas Barang</label>
                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
            </div>

            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Publikasikan Pengumuman Tamu
            </button>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-6">
        <h2 class="font-display text-lg font-bold text-slate-900">Pengumuman Tamu Tercatat ({{ $daftarUmum->count() }})</h2>
        <div class="mt-4 space-y-3">
            @forelse ($daftarUmum as $item)
                <div class="flex gap-3.5 rounded-xl border border-slate-200 p-3.5">
                    <img src="{{ ImagePrivacyService::publicUrl($item->foto_jelas) }}" alt="{{ $item->nama_barang }}"
                         class="h-16 w-16 shrink-0 rounded-xl object-cover bg-slate-100">
                    <div class="min-w-0 flex-1 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-semibold text-slate-500">{{ $item->id_pengumuman }}</span>
                            <span class="rounded-full border border-cyan-200 bg-cyan-50 px-2 py-0.5 text-[11px] font-semibold text-cyan-800">{{ $item->status_pengumuman }}</span>
                        </div>
                        <p class="mt-1 font-display text-sm font-bold text-slate-900">{{ $item->nama_barang }}</p>
                        <p class="text-slate-600">Pelapor: {{ $item->nama_pelapor_umum }} ({{ $item->kontak_pelapor }})</p>
                        <p class="text-slate-500">{{ $item->lokasi?->nama_gedung }} &bull; {{ $item->waktu_posting->format('d M Y H:i') }}</p>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-200 p-10 text-center text-sm text-slate-500">
                    Belum ada pengumuman kehilangan tamu yang diinputkan posko.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
