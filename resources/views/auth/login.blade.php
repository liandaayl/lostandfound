@extends('layouts.auth')

@section('title', 'Masuk | LostFound Campus')
@section('card_width', 'max-w-md')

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
                <p class="text-xs text-slate-500">Barang Hilang &amp; Temuan</p>
            </div>
        </a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-1.5 rounded-xl bg-slate-100 p-1 text-center text-xs font-semibold">
        <a href="{{ route('login') }}"
           class="rounded-lg bg-white py-2 text-slate-900 shadow-sm">
            Masuk
        </a>
        <a href="{{ route('register') }}"
           class="rounded-lg py-2 text-slate-600 transition hover:text-slate-900">
            Daftar
        </a>
    </div>

    <form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   placeholder="nama@kampus.ac.id"
                   @if($errors->has('email')) style="border-color: #E11D48;" @endif
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            @error('email')
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
            <input id="password" type="password" name="password" required
                   placeholder="••••••••"
                   @if($errors->has('password')) style="border-color: #E11D48;" @endif
                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            @error('password')
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-600">
            <span>Ingat sesi saya</span>
        </label>

        <button type="submit"
                class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
            Masuk Sekarang
        </button>
    </form>
</div>
@endsection
