<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LostFound Campus | Layanan Barang Hilang & Temuan Kampus')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .tk-pub-canvas {
            background:
                radial-gradient(circle at 14% 6%, rgba(219, 234, 254, 0.72) 0%, rgba(248, 250, 252, 0) 40%),
                radial-gradient(circle at 90% 10%, rgba(224, 242, 254, 0.75) 0%, rgba(248, 250, 252, 0) 44%),
                radial-gradient(circle at 52% 94%, rgba(219, 234, 254, 0.42) 0%, rgba(248, 250, 252, 0) 50%),
                #F4F7FB;
        }
        .tk-glass {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.96);
            box-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.06), 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .tk-card {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(226, 232, 240, 0.88);
            box-shadow: 0 8px 24px -12px rgba(15, 23, 42, 0.07);
        }
        .tk-track {
            height: 8px;
            border-radius: 999px;
            background: repeating-linear-gradient(
                -55deg,
                #E2E8F0,
                #E2E8F0 3px,
                #F1F5F9 3px,
                #F1F5F9 6px
            );
            overflow: hidden;
        }
        .tk-track-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.5s ease;
        }
        .tk-shell {
            display: flex;
            min-height: 100vh;
            padding: 0;
            gap: 0;
            align-items: stretch;
            overflow-x: clip;
        }
        .tk-sidebar {
            border-radius: 0;
        }
        @media (min-width: 1024px) {
            .tk-shell {
                padding: 1rem;
                gap: 1.25rem;
                align-items: flex-start;
            }
            .tk-sidebar {
                position: sticky;
                top: 1rem;
                height: calc(100vh - 2rem);
                width: 248px !important;
                border-radius: 1rem;
                overflow: hidden;
            }
            .tk-topbar {
                top: 1rem !important;
            }
        }
        .tk-main-wrap {
            width: 100%;
            min-width: 0;
            padding: 0.75rem;
        }
        @media (min-width: 640px) {
            .tk-main-wrap {
                padding: 1rem;
            }
        }
        @media (min-width: 1024px) {
            .tk-main-wrap {
                padding: 0;
                min-height: calc(100vh - 2rem);
            }
        }
        :where(.grid) {
            grid-template-columns: minmax(0, 1fr);
        }
        :where(.grid > *) {
            min-width: 0;
        }
        canvas {
            max-width: 100% !important;
        }
        @media (max-width: 639px) {
            .tk-filter-bar {
                flex-direction: column;
                align-items: stretch;
                gap: 0.75rem;
            }
            .tk-filter-pills {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.5rem;
                width: 100%;
            }
            .tk-filter-pills > a {
                justify-content: center;
                text-align: center;
                width: 100%;
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }
            .tk-filter-pills > a.tk-pill-span-2 {
                grid-column: span 2 / span 2;
            }
            .tk-toolbar-cta {
                width: 100%;
                justify-content: center;
                text-align: center;
            }
            .tk-card-head-row {
                flex-direction: column;
                align-items: stretch;
            }
            .tk-card-head-row > button,
            .tk-card-head-row > a {
                width: 100%;
                justify-content: center;
            }
        }
        .tk-blur-privacy {
            filter: blur(7px);
            transform: scale(1.1);
        }
        .tk-dropdown-kampus {
            right: 0;
            max-width: calc(100vw - 2.5rem);
        }
        @media (max-width: 639px) {
            .tk-dropdown-kampus {
                left: 0;
                right: auto;
            }
        }
        .tk-responsive-row {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        @media (min-width: 640px) {
            .tk-responsive-row {
                flex-direction: row;
            }
        }
        .tk-break-anywhere {
            overflow-wrap: anywhere;
        }
        .tk-pub-head-left {
            order: 1;
        }
        .tk-pub-head-auth {
            order: 2;
        }
        .tk-pub-search {
            order: 3;
            width: 100%;
        }
        .tk-pub-search-input {
            flex: 1 1 0%;
            min-width: 0;
            width: 0;
        }
        .tk-pub-search-select {
            max-width: 7.25rem;
            min-width: 0;
        }
        @media (min-width: 768px) {
            .tk-pub-head-left {
                order: 1;
            }
            .tk-pub-search {
                order: 2;
                width: auto;
            }
            .tk-pub-search-input {
                width: 155px;
                flex: 0 1 auto;
            }
            .tk-pub-search-select {
                max-width: 10rem;
            }
            .tk-pub-head-auth {
                order: 3;
                margin-left: auto;
            }
        }
        @media (min-width: 1024px) {
            .tk-pub-search-input {
                width: 210px;
            }
            .tk-pub-search-select {
                max-width: 12rem;
            }
        }
        @keyframes tkPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(1.25); }
        }
        .tk-live-dot {
            animation: tkPulse 2.2s ease-in-out infinite;
        }
    </style>
</head>
<body x-data="{ sidebarOpen: false }" class="tk-pub-canvas min-h-screen text-[#0F172A]">
    <div class="tk-shell">
        <!-- Mobile backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
             class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-xs lg:hidden"></div>

        <!-- Floating Left Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="tk-glass tk-sidebar fixed inset-y-0 left-0 z-40 flex w-72 shrink-0 flex-col transition-transform duration-200 lg:static lg:translate-x-0">
            <div class="flex h-16 items-center justify-between border-b border-slate-200 px-5">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('img/logo.jpg') }}"
                         onerror="this.onerror=null;this.src='{{ asset('img/logo-lf.svg') }}';"
                         alt="Logo LostFound Campus"
                         class="h-9 w-9 shrink-0 rounded-full object-cover shadow-sm"
                         style="border: 1px solid #E2E8F0;">
                    <div class="min-w-0">
                        <span class="font-display text-sm font-extrabold text-slate-900 block truncate">LostFound Campus</span>
                        <p class="text-[11px] font-medium text-slate-500 -mt-0.5 truncate">Barang Hilang &amp; Temuan</p>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3.5 py-4 text-sm font-medium">
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</p>

                <a href="{{ route('home') }}"
                   class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('home') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Beranda</span>
                </a>

                @if (! auth()->check() || auth()->user()->isMahasiswa())
                    <a href="{{ route('temuan.create') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('temuan.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Lapor Temuan</span>
                    </a>

                    <a href="{{ route('pengumuman.create') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('pengumuman.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                        <span>Lapor Hilang</span>
                    </a>
                @endif

                @auth
                    @if (auth()->user()->isMahasiswa())
                        <a href="{{ route('mahasiswa.aktivitas') }}"
                           class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('mahasiswa.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Aktivitas Saya</span>
                        </a>
                    @elseif (auth()->user()->isAdminKampus())
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center gap-2.5 rounded-xl bg-blue-50 px-3 py-2.5 font-semibold text-blue-700 hover:bg-blue-100">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Dashboard Posko</span>
                        </a>
                    @elseif (auth()->user()->isSuperAdmin())
                        <a href="{{ route('superadmin.dashboard') }}"
                           class="flex items-center gap-2.5 rounded-xl bg-blue-50 px-3 py-2.5 font-semibold text-blue-700 hover:bg-blue-100">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Dashboard Super Admin</span>
                        </a>
                    @endif
                @endauth

                @if (isset($navKampusList) && $navKampusList->isNotEmpty())
                    <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Katalog Kampus</p>
                    @foreach ($navKampusList as $nk)
                        @php
                            $isCurrentKampus = request()->routeIs('kampus.show') && request()->route('id_kampus') === $nk->id_kampus;
                        @endphp
                        <a href="{{ route('kampus.show', $nk->id_kampus) }}"
                           class="flex items-center rounded-xl px-3 py-2 text-xs transition {{ $isCurrentKampus ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <span class="truncate">{{ $nk->nama_kampus }}</span>
                        </a>
                    @endforeach
                @endif
            </nav>

            <div class="border-t border-slate-200 p-4">
                @auth
                    <div class="rounded-xl bg-slate-100 p-3">
                        <p class="truncate text-xs font-semibold text-slate-900">{{ auth()->user()->nama_lengkap }}</p>
                        <p class="truncate text-[11px] text-slate-500">
                            {{ auth()->user()->role }}
                            @if (auth()->user()->kampus)
                                &bull; {{ auth()->user()->kampus->nama_kampus }}
                            @endif
                        </p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="mt-2.5">
                        @csrf
                        <button type="submit"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                            Keluar
                        </button>
                    </form>
                @else
                    <div class="rounded-xl border border-cyan-200 bg-cyan-50/70 p-3 text-[11px] leading-relaxed text-cyan-950">
                        <strong class="block text-cyan-900">Tamu / Umum?</strong>
                        Telusuri katalog tanpa akun, lalu bawa KTP/SIM ke Posko Keamanan kampus terkait.
                    </div>
                @endauth
            </div>
        </aside>

        <!-- Right Main Workspace -->
        <div class="tk-main-wrap flex min-w-0 flex-1 flex-col gap-5">
            <!-- Floating Top Bar -->
            <header class="tk-glass tk-topbar sticky top-0 z-20 flex flex-wrap items-center justify-between gap-2.5 rounded-2xl px-3.5 py-3 sm:px-5">
                <div class="tk-pub-head-left flex min-w-0 items-center gap-2.5 lg:hidden">
                    <button @click="sidebarOpen = true" type="button" aria-label="Buka Menu"
                            class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2">
                        <img src="{{ asset('img/logo.jpg') }}"
                             onerror="this.onerror=null;this.src='{{ asset('img/logo-lf.svg') }}';"
                             alt="Logo LostFound Campus"
                             class="h-8 w-8 shrink-0 rounded-full object-cover shadow-sm"
                             style="border: 1px solid #E2E8F0;">
                        <span class="font-display text-sm font-bold text-slate-900 truncate">LostFound</span>
                    </a>
                </div>

                @if (isset($navKampusList) && $navKampusList->isNotEmpty())
                    <form x-data="{ targetKampus: '{{ request()->route('id_kampus') ?? $navKampusList->first()->id_kampus }}', keyword: '{{ request()->query('q', '') }}' }"
                          @submit.prevent="window.location.href = '{{ url('/kampus') }}/' + encodeURIComponent(targetKampus) + (keyword.trim() ? '?q=' + encodeURIComponent(keyword.trim()) : '')"
                          class="tk-pub-search flex items-center gap-1.5 sm:gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 shadow-sm">
                        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                        </svg>
                        <input type="text" x-model="keyword" placeholder="Cari barang hilang / temuan..."
                               class="tk-pub-search-input bg-transparent text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none">
                        <select x-model="targetKampus"
                                class="tk-pub-search-select rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-medium text-slate-700 focus:outline-none">
                            @foreach ($navKampusList as $nk)
                                <option value="{{ $nk->id_kampus }}">{{ \Illuminate\Support\Str::limit($nk->nama_kampus, 22) }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                                class="shrink-0 rounded-lg bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700">
                            Cari
                        </button>
                    </form>
                @endif

                @auth
                    <div class="hidden md:flex items-center gap-2 shrink-0 tk-pub-head-auth">
                        <span class="flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            <span class="tk-live-dot h-2 w-2 rounded-full bg-emerald-600"></span>
                            {{ auth()->user()->nama_lengkap }}
                        </span>
                    </div>
                @else
                    <div class="tk-pub-head-auth flex items-center gap-2 shrink-0">
                        <a href="{{ route('login') }}"
                           class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 sm:px-3.5 sm:py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 whitespace-nowrap">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}"
                           class="rounded-xl bg-blue-600 px-3 py-1.5 sm:px-4 sm:py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 whitespace-nowrap">
                            Daftar
                        </a>
                    </div>
                @endauth
            </header>

            <main class="flex-1 flex flex-col min-w-0 w-full">
                @if (session('success') || session('error') || session('info') || $errors->any())
                    <div class="mb-5">
                        @include('partials.toast')
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="mt-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 text-xs text-slate-600 shadow-sm">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('img/logo.jpg') }}"
                             onerror="this.onerror=null;this.src='{{ asset('img/logo-lf.svg') }}';"
                             alt="Logo LostFound Campus"
                             class="h-9 w-9 shrink-0 rounded-full object-cover shadow-sm"
                             style="border: 1px solid #E2E8F0;">
                        <div>
                            <p class="font-display text-sm font-bold text-slate-900">LostFound Campus</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                &copy; {{ date('Y') }} Dikembangkan oleh <span class="font-semibold text-slate-700">{{ config('app.developer_name') }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="mailto:{{ config('app.developer_email') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700">
                            <svg class="h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span class="tk-break-anywhere">{{ config('app.developer_email') }}</span>
                        </a>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('app.developer_phone')) }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700">
                            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span>{{ config('app.developer_phone') }}</span>
                        </a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
