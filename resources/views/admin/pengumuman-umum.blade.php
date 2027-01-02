@php
    use App\Services\ImagePrivacyService;
@endphp
@extends('layouts.panel')

@section('title', 'Laporan Barang Hilang | LostFound Campus')
@section('header', 'Laporan Barang Hilang Kampus')

@section('content')
<div class="flex-1 flex flex-col gap-6"
     x-data="{
         ...tkTablePager({{ $daftarPengumuman->count() }}),
         createModal: {{ $errors->any() ? 'true' : 'false' }},
         detailModal: false,
         activeItem: null,
         openDetail(item) {
             this.activeItem = item;
             this.detailModal = true;
         }
     }">

    <!-- Filter Bar -->
    <div class="tk-filter-bar flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="tk-filter-pills flex flex-wrap items-center gap-2 text-xs font-semibold">
            <a href="{{ route('admin.pengumuman-umum.create') }}"
               class="inline-flex items-center rounded-xl px-3.5 py-2 {{ $statusFilter === '' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Semua ({{ $counts['total'] }})
            </a>
            <a href="{{ route('admin.pengumuman-umum.create', ['status' => 'Dicari']) }}"
               class="inline-flex items-center rounded-xl px-3.5 py-2 {{ $statusFilter === 'Dicari' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Dicari ({{ $counts['dicari'] }})
            </a>
            <a href="{{ route('admin.pengumuman-umum.create', ['status' => 'Sudah Ditemukan']) }}"
               class="tk-pill-span-2 inline-flex items-center rounded-xl px-3.5 py-2 {{ $statusFilter === 'Sudah Ditemukan' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Sudah Ditemukan
            </a>
        </div>

        <button type="button" @click="createModal = true"
                class="tk-toolbar-cta inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Input Laporan Tamu</span>
        </button>
    </div>

    <!-- Tabel Daftar Laporan Kehilangan Mahasiswa & Tamu -->
    <div x-init="initPager($el)" class="flex-1 flex flex-col justify-between rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div>
        <div data-tk-card-header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Daftar Barang Hilang Tercatat ({{ $daftarPengumuman->count() }})</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Mencakup laporan kehilangan dari <strong>Mahasiswa ({{ $counts['mahasiswa'] }})</strong> maupun bantuan <strong>Tamu / Umum ({{ $counts['umum'] }})</strong> di kampus Anda.
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Barang</th>
                        <th class="px-5 py-3.5">Kategori &amp; Lokasi</th>
                        <th class="px-5 py-3.5">Pelapor &amp; Kontak</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($daftarPengumuman as $item)
                        @php
                            $isMahasiswa = $item->id_pengguna !== null;
                            $namaPelapor = $isMahasiswa ? ($item->pengguna?->nama_lengkap ?? 'Mahasiswa') : $item->nama_pelapor_umum;
                            $fotoUrl = ImagePrivacyService::publicUrl($item->foto_jelas);
                            $payload = [
                                'id_pengumuman' => $item->id_pengumuman,
                                'nama_barang' => $item->nama_barang,
                                'kategori_barang' => $item->kategori_barang,
                                'deskripsi_detail' => $item->deskripsi_detail,
                                'foto_url' => $fotoUrl,
                                'lokasi' => ($item->lokasi?->nama_gedung ?? '-') . ' — ' . ($item->lokasi?->lantai_zona ?? ''),
                                'waktu_hilang' => $item->perkiraan_waktu_hilang->format('d M Y, H:i'),
                                'tipe' => $isMahasiswa ? 'Mahasiswa' : 'Tamu / Umum',
                                'pelapor' => $namaPelapor,
                                'nim' => $item->pengguna?->nim_nip,
                                'kontak' => $item->kontak_pelapor,
                                'status' => $item->status_pengumuman,
                            ];
                        @endphp
                        <tr data-tk-row x-show="isRowVisible({{ $loop->index }})">
                            <td class="tk-cell-main px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $fotoUrl }}" alt="{{ $item->nama_barang }}"
                                         class="h-14 w-14 shrink-0 rounded-xl object-cover bg-slate-100">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ $item->nama_barang }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">{{ $item->id_pengumuman }} &bull; {{ $item->waktu_posting->format('d M Y H:i') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Kategori &amp; Lokasi" class="px-5 py-4 text-xs">
                                <div class="min-w-0">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-700">{{ $item->kategori_barang }}</span>
                                    <p class="mt-1 font-medium text-slate-800">{{ $item->lokasi?->nama_gedung ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $item->lokasi?->lantai_zona ?? '-' }}</p>
                                </div>
                            </td>
                            <td data-label="Pelapor &amp; Kontak" class="px-5 py-4 text-xs">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center justify-end sm:justify-start gap-1.5">
                                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $isMahasiswa ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-cyan-200 bg-cyan-50 text-cyan-800' }}">
                                            {{ $isMahasiswa ? 'Mahasiswa' : 'Umum' }}
                                        </span>
                                        <span class="font-semibold text-slate-900">{{ $namaPelapor }}</span>
                                    </div>
                                    @if ($item->pengguna?->nim_nip)
                                        <p class="mt-0.5 font-mono text-[11px] text-slate-500">NIM: {{ $item->pengguna->nim_nip }}</p>
                                    @endif
                                    <p class="mt-0.5 font-semibold text-blue-700">{{ $item->kontak_pelapor }}</p>
                                </div>
                            </td>
                            <td data-label="Status" class="px-5 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $item->status_pengumuman === 'Dicari' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                    {{ $item->status_pengumuman }}
                                </span>
                            </td>
                            <td data-label="Aksi" class="tk-cell-actions px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click='openDetail(@json($payload))'
                                            title="Lihat Detail"
                                            aria-label="Lihat Detail"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                    @if ($item->status_pengumuman === 'Dicari')
                                        <form method="POST" action="{{ route('admin.pengumuman-umum.selesai', $item->id_pengumuman) }}" class="inline"
                                              onsubmit="return confirm('Tandai laporan barang hilang ini sudah ditemukan?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    title="Tandai Sudah Ditemukan"
                                                    aria-label="Tandai Sudah Ditemukan"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 transition hover:bg-emerald-100">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada laporan barang hilang pada kampus Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>

        @include('partials.table-pager')
    </div>

    <!-- Modal Detail Laporan Barang Hilang -->
    <div x-show="detailModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="detailModal = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <template x-if="activeItem">
                <div>
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                        <div>
                            <span class="font-mono text-xs font-semibold text-blue-600" x-text="activeItem.id_pengumuman + ' • ' + activeItem.tipe"></span>
                            <h3 class="mt-1 font-display text-xl font-bold text-slate-900" x-text="activeItem.nama_barang"></h3>
                        </div>
                        <button type="button" @click="detailModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 grid gap-5 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <img :src="activeItem.foto_url" alt="Foto barang hilang"
                                 class="w-full rounded-xl border border-slate-200 object-cover bg-slate-100">
                        </div>
                        <div class="space-y-3 sm:col-span-7 text-sm">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs font-medium text-slate-500">Pelapor</p>
                                <p class="font-semibold text-slate-900" x-text="activeItem.pelapor"></p>
                                <p class="text-xs text-slate-600" x-text="(activeItem.nim ? 'NIM: ' + activeItem.nim + ' • ' : '') + 'Kontak: ' + activeItem.kontak"></p>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3 text-xs space-y-1">
                                <p><strong class="text-slate-600">Kategori:</strong> <span x-text="activeItem.kategori_barang"></span></p>
                                <p><strong class="text-slate-600">Lokasi Perkiraan:</strong> <span x-text="activeItem.lokasi"></span></p>
                                <p><strong class="text-slate-600">Waktu Hilang:</strong> <span x-text="activeItem.waktu_hilang"></span></p>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3">
                                <p class="text-xs font-semibold text-slate-500">Deskripsi Detail</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-700" x-text="activeItem.deskripsi_detail"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Modal Input Pengumuman Milik Tamu -->
    <div x-show="createModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="createModal = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">Input Pengumuman Milik Tamu</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Bantu pengunjung non-mahasiswa mempublikasikan laporan barang hilang.</p>
                </div>
                <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.pengumuman-umum.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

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

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Publikasikan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
