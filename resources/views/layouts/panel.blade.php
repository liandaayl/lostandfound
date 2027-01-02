<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Posko | LostFound Campus')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        window.tkTablePager = function (totalRows) {
            return {
                totalRows: Number(totalRows || 0),
                page: 1,
                perPage: 8,
                cachedRowH: 0,
                pagerCard: null,

                totalPages() {
                    return Math.max(1, Math.ceil(this.totalRows / Math.max(1, this.perPage)));
                },
                startIndex() {
                    return this.totalRows === 0 ? 0 : (this.page - 1) * this.perPage;
                },
                endIndex() {
                    return Math.min(this.totalRows, this.page * this.perPage);
                },
                isRowVisible(idx) {
                    return idx >= this.startIndex() && idx < this.endIndex();
                },
                goToPage(p) {
                    const maxPage = this.totalPages();
                    if (p < 1) p = 1;
                    if (p > maxPage) p = maxPage;
                    this.page = p;
                },
                recalcPerPage() {
                    if (!this.pagerCard || this.totalRows === 0) return;
                    if (window.innerWidth < 1024) {
                        this.perPage = window.innerWidth < 768 ? 4 : 8;
                        if (this.page > this.totalPages()) this.page = this.totalPages();
                        return;
                    }

                    const cardRect = this.pagerCard.getBoundingClientRect();
                    const cardTopDoc = cardRect.top + window.scrollY;
                    const targetCardHeight = (window.innerHeight - 16) - cardTopDoc;
                    if (targetCardHeight < 220) return;

                    const headerEl = this.pagerCard.querySelector('[data-tk-card-header]');
                    const theadEl = this.pagerCard.querySelector('thead');
                    const pagerEl = this.pagerCard.querySelector('[data-tk-pager-footer]');

                    const rows = Array.from(this.pagerCard.querySelectorAll('tbody tr[data-tk-row]'));
                    const visibleRow = rows.find(r => r.offsetParent !== null);
                    if (visibleRow) {
                        const h = visibleRow.getBoundingClientRect().height;
                        if (h > 20) this.cachedRowH = h;
                    }

                    const headerH = headerEl ? headerEl.getBoundingClientRect().height : 80;
                    const theadH = theadEl ? theadEl.getBoundingClientRect().height : 44;
                    const pagerH = pagerEl ? pagerEl.getBoundingClientRect().height : 69;
                    const rowH = this.cachedRowH > 20 ? this.cachedRowH : 62;

                    const availableBody = targetCardHeight - headerH - theadH - pagerH - 6;
                    const fit = Math.max(4, Math.min(25, Math.floor(availableBody / rowH)));
                    this.perPage = fit;
                    if (this.page > this.totalPages()) {
                        this.page = this.totalPages();
                    }
                },
                initPager(cardEl) {
                    this.pagerCard = cardEl;
                    this.$nextTick(() => {
                        this.recalcPerPage();
                        setTimeout(() => this.recalcPerPage(), 80);
                    });
                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(() => this.recalcPerPage());
                    }
                    window.addEventListener('resize', () => this.recalcPerPage());
                }
            };
        };
    </script>
    <style>
        .tk-canvas {
            background:
                radial-gradient(circle at 12% 8%, rgba(219, 234, 254, 0.72) 0%, rgba(248, 250, 252, 0) 42%),
                radial-gradient(circle at 88% 12%, rgba(224, 242, 254, 0.75) 0%, rgba(248, 250, 252, 0) 44%),
                radial-gradient(circle at 52% 96%, rgba(219, 234, 254, 0.45) 0%, rgba(248, 250, 252, 0) 52%),
                #F4F7FB;
        }
        .tk-glass {
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.07), 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .tk-card {
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(226, 232, 240, 0.85);
            box-shadow: 0 8px 24px -12px rgba(15, 23, 42, 0.08);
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
        .tk-panel-topbar {
            min-height: 4rem;
        }
        .tk-badge-truncate {
            max-width: 10.5rem;
        }
        @media (min-width: 640px) {
            .tk-badge-truncate {
                max-width: none;
            }
        }
        .tk-modal-grid-2 {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (min-width: 640px) {
            .tk-modal-grid-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        [class*="overflow-x-auto"] {
            -webkit-overflow-scrolling: touch;
        }
        @media (max-width: 767px) {
            table.tk-mobile-table {
                display: block;
                width: 100%;
            }
            table.tk-mobile-table thead {
                display: none;
            }
            table.tk-mobile-table tbody {
                display: block;
                width: 100%;
            }
            table.tk-mobile-table tbody tr {
                display: block;
                width: 100%;
                padding: 0.75rem 1rem;
            }
            table.tk-mobile-table td[data-label] {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 0.75rem;
                width: 100%;
                padding: 0.26rem 0 !important;
                text-align: right !important;
                white-space: normal !important;
                overflow-wrap: anywhere;
            }
            table.tk-mobile-table td[data-label]::before {
                content: attr(data-label);
                flex: 0 0 auto;
                font-size: 0.6875rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                color: #64748B;
                text-align: left;
                padding-top: 0.1rem;
            }
            table.tk-mobile-table td.tk-cell-main {
                display: block;
                width: 100%;
                padding: 0 0 0.5rem 0 !important;
                margin-bottom: 0.25rem;
                border-bottom: 1px solid #F1F5F9;
                text-align: left !important;
                white-space: normal !important;
            }
            table.tk-mobile-table td.tk-cell-actions {
                align-items: center;
                margin-top: 0.35rem;
                padding-top: 0.5rem !important;
                border-top: 1px dashed #E2E8F0;
            }
            table.tk-mobile-table td[colspan] {
                display: block;
                width: 100%;
                padding: 2rem 1rem !important;
                text-align: center !important;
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
<body x-data="{ sidebarOpen: false }" class="tk-canvas min-h-screen text-[#0F172A]">
    <div class="tk-shell">
        <!-- Mobile backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
             class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-xs lg:hidden"></div>

        <!-- Floating Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="tk-glass tk-sidebar fixed inset-y-0 left-0 z-40 flex w-72 shrink-0 flex-col transition-transform duration-200 lg:static lg:translate-x-0">
            <div class="flex h-16 items-center justify-between border-b border-slate-200/70 px-5">
                <a href="{{ auth()->user()->isSuperAdmin() ? route('superadmin.dashboard') : route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('img/logo.jpg') }}"
                         onerror="this.onerror=null;this.src='{{ asset('img/logo-lf.svg') }}';"
                         alt="Logo LostFound Campus"
                         class="h-9 w-9 shrink-0 rounded-full object-cover shadow-sm"
                         style="border: 1px solid #E2E8F0;">
                    <div class="min-w-0">
                        <span class="font-display text-sm font-extrabold text-slate-900 block truncate">LostFound Campus</span>
                        <p class="text-[11px] font-medium text-slate-500 -mt-0.5 truncate">
                            {{ auth()->user()->isSuperAdmin() ? 'Super Admin' : 'Admin Posko' }}
                        </p>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3.5 py-4 text-sm font-medium">
                @if (auth()->user()->isAdminKampus())
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operasional Posko</p>

                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Ringkasan &amp; KPI</span>
                    </a>

                    <a href="{{ route('admin.serah-terima.tahap1') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.serah-terima.tahap1*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>Penitipan (Tahap 1)</span>
                    </a>

                    <a href="{{ route('admin.klaim.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.klaim.index') || request()->routeIs('admin.klaim.update-status') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Verifikasi Klaim &amp; Tahap 2</span>
                    </a>

                    <a href="{{ route('admin.klaim.manual') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.klaim.manual*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Klaim Non-Mahasiswa</span>
                    </a>

                    <a href="{{ route('admin.pengumuman-umum.create') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.pengumuman-umum.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                        <span>Laporan Barang Hilang</span>
                    </a>

                    <a href="{{ route('admin.retensi.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.retensi.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Masa Simpan &amp; Dokumen</span>
                    </a>

                    <a href="{{ route('admin.audit-log.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.audit-log.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <span>Audit Log</span>
                    </a>

                    <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Master Data Kampus</p>

                    <a href="{{ route('admin.master.gedung.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.master.gedung.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Gedung &amp; Lokasi</span>
                    </a>

                    <a href="{{ route('admin.master.posko.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.master.posko.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>Posko Keamanan</span>
                    </a>

                    <a href="{{ route('admin.master.loker.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('admin.master.loker.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Manajemen Loker</span>
                    </a>
                @elseif (auth()->user()->isSuperAdmin())
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Manajemen Pusat</p>

                    <a href="{{ route('superadmin.dashboard') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('superadmin.dashboard') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Statistik Aktivitas</span>
                    </a>

                    <a href="{{ route('superadmin.kampus.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('superadmin.kampus.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                        </svg>
                        <span>Kampus Mitra</span>
                    </a>

                    <a href="{{ route('superadmin.admin-kampus.index') }}"
                       class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition {{ request()->routeIs('superadmin.admin-kampus.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Akun Admin Kampus</span>
                    </a>
                @endif
            </nav>

            <div class="border-t border-slate-200 p-4">
                <div class="rounded-xl bg-slate-100 p-3">
                    <p class="text-xs font-semibold text-slate-900 truncate">{{ auth()->user()->nama_lengkap }}</p>
                    <p class="text-[11px] text-slate-500 truncate">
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
            </div>
        </aside>

        <!-- Content -->
        <div class="tk-main-wrap flex min-w-0 flex-1 flex-col gap-5">
            <header class="tk-glass tk-topbar tk-panel-topbar sticky top-0 z-20 flex flex-wrap items-center justify-between gap-2.5 rounded-2xl px-4 py-2.5 sm:px-5">
                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                    <button @click="sidebarOpen = true" type="button" aria-label="Buka Menu"
                            class="shrink-0 rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-100 lg:hidden">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="font-display text-base font-bold text-slate-900 truncate sm:text-lg">@yield('header', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if (auth()->user()->kampus)
                        <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                            <span class="tk-live-dot h-2 w-2 shrink-0 rounded-full bg-emerald-600"></span>
                            <span class="tk-badge-truncate truncate">{{ auth()->user()->kampus->nama_kampus }}</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                            <span class="tk-live-dot h-2 w-2 shrink-0 rounded-full bg-emerald-600"></span>
                            <span>Pusat Terintegrasi</span>
                        </span>
                    @endif
                </div>
            </header>

            <main class="flex-1 flex flex-col min-w-0 w-full">
                @if (session('success') || session('error') || session('info') || $errors->any())
                    <div class="mb-5">
                        @include('partials.toast')
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
