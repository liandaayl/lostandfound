@php
    use App\Services\ImagePrivacyService;
@endphp
@extends('layouts.app')

@section('title', 'Ajukan Klaim Rahasia — LostFound Campus')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6 flex items-center gap-2 text-xs font-medium text-slate-500">
        <a href="{{ route('barang.detail', $barang->id_barang) }}" class="hover:text-blue-600">&larr; Kembali ke Detail Barang</a>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center gap-2">
            @if ($isLintasKampus)
                <span class="inline-flex rounded-full border border-violet-200 bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">
                    Klaim Lintas Kampus
                </span>
            @else
                <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                    Internal Kampus
                </span>
            @endif
        </div>

        <h1 class="mt-3 font-display text-2xl font-bold text-slate-900">Ajukan Klaim: {{ $barang->nama_barang }}</h1>
        <p class="mt-1 text-sm text-slate-600">
            Jawab pertanyaan rahasia di bawah ini dengan akurat untuk membuktikan bahwa Anda adalah pemilik sah barang tersebut.
        </p>

        <!-- Ringkasan barang -->
        <div class="mt-5 tk-responsive-row rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:items-center">
            <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                <img src="{{ ImagePrivacyService::publicUrl($barang->foto_publik) }}"
                     alt="Foto disamarkan {{ $barang->nama_barang }}"
                     class="h-full w-full object-cover tk-blur-privacy">
            </div>
            <div class="text-sm">
                <p class="font-semibold text-slate-900">{{ $barang->nama_barang }} <span class="font-mono text-xs text-slate-500">({{ $barang->id_barang }})</span></p>
                <p class="text-xs text-slate-600">{{ $barang->kampus->nama_kampus }} &bull; {{ $barang->lokasi->nama_gedung }}</p>
                <p class="mt-1 text-xs text-slate-500">Disimpan di {{ $barang->loker?->posko?->nama_posko ?? 'Posko Keamanan' }} (Loker {{ $barang->loker?->kode_loker ?? '-' }})</p>
            </div>
        </div>

        <form method="POST" action="{{ route('klaim.store', $barang->id_barang) }}" class="mt-6 space-y-5">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nama Pengklaim</label>
                    <input type="text" value="{{ $user->nama_lengkap }}" disabled
                           class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-600">
                </div>
                <div>
                    <label for="nomor_identitas" class="block text-sm font-medium text-slate-700">Nomor KTM (NIM)</label>
                    <input id="nomor_identitas" type="text" name="nomor_identitas"
                           value="{{ old('nomor_identitas', $user->nim_nip) }}" required maxlength="30"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                </div>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-800">Pertanyaan Rahasia dari Penemu</p>
                <p class="mt-1 text-base font-bold text-slate-900">{{ $barang->pertanyaan_rahasia }}</p>
            </div>

            <div>
                <label for="jawaban_pengklaim" class="block text-sm font-medium text-slate-700">Jawaban Anda</label>
                <textarea id="jawaban_pengklaim" name="jawaban_pengklaim" rows="3" required maxlength="2000"
                          placeholder="Tuliskan ciri spesifik atau jawaban yang paling tepat sesuai barang milik Anda..."
                          class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">{{ old('jawaban_pengklaim') }}</textarea>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                <a href="{{ route('barang.detail', $barang->id_barang) }}"
                   class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    Kirim Pengajuan Klaim
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
