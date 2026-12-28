@extends('layouts.auth')

@section('title', 'Daftar | LostFound Campus')
@section('card_width', 'max-w-lg')

@section('content')
<div class="tk-glass rounded-2xl p-6 sm:p-8">
    <div class="flex flex-col items-center text-center">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
            <img src="{{ asset('img/logo.jpg') }}"
                 onerror="this.onerror=null;this.src='{{ asset('img/logo-lf.svg') }}';"
                 alt="Logo LostFound Campus"
                 class="h-12 w-12 rounded-full object-cover shadow-sm"
                 style="border: 1px solid #E2E8F0;">
            <div class="text-left">
                <span class="font-display text-lg font-extrabold text-slate-900">LostFound Campus</span>
                <p class="text-xs text-slate-500">Registrasi Akun Mahasiswa</p>
            </div>
        </a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-1.5 rounded-xl bg-slate-100 p-1 text-center text-xs font-semibold">
        <a href="{{ route('login') }}"
           class="rounded-lg py-2 text-slate-600 transition hover:text-slate-900">
            Masuk
        </a>
        <a href="{{ route('register') }}"
           class="rounded-lg bg-white py-2 text-slate-900 shadow-sm">
            Daftar
        </a>
    </div>

    <form method="POST" action="{{ route('register.post') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="nama_lengkap" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
            <input id="nama_lengkap" type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required
                   placeholder="Contoh: Budi Santoso"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email Kampus</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                   placeholder="nama@kampus.ac.id"
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            <p class="mt-1 text-xs text-slate-500">Gunakan email resmi dari perguruan tinggi Anda.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="nim_nip" class="block text-sm font-medium text-slate-700">NIM</label>
                <input id="nim_nip" type="text" name="nim_nip" value="{{ old('nim_nip') }}" required
                       placeholder="25.12.3691"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>
            <div>
                <label for="no_hp" class="block text-sm font-medium text-slate-700">No. HP / WhatsApp</label>
                <input id="no_hp" type="text" name="no_hp" value="{{ old('no_hp') }}" required
                       placeholder="081234567890"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
                <input id="password" type="password" name="password" required minlength="8"
                       placeholder="Minimal 8 karakter"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                       placeholder="Ulangi kata sandi"
                       class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            </div>
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
            Daftar &amp; Masuk
        </button>
    </form>
</div>
@endsection
