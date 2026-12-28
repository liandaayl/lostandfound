@extends('layouts.app')

@section('title', 'Akses Ditolak (403) — TemuKampus')

@section('content')
<div class="mx-auto max-w-xl px-4 py-20 text-center">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        <h1 class="mt-4 font-display text-2xl font-bold text-slate-900">Akses Ditolak</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.' }}</p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('home') }}" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
@endsection
