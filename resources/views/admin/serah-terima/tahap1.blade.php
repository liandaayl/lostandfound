@extends('layouts.panel')

@section('title', 'Penitipan ke Posko | LostFound Campus')
@section('header', 'Antrean Penitipan & Serah Terima Tahap 1')

@section('content')
<div class="space-y-8" x-data="{ selectedBarang: '{{ old('id_barang') }}', selectedNama: '' }">
    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Antrean Barang Menunggu Titip -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-7">
            <h2 class="font-display text-lg font-bold text-slate-900">Antrean Barang Menunggu Titip ({{ $antreanBarang->count() }})</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih barang yang baru diserahkan penemu ke Posko untuk ditugaskan ke loker kosong.</p>

            @if ($antreanBarang->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-200 p-10 text-center text-sm text-slate-500">
                    Tidak ada barang berstatus <em>Menunggu Titip</em> saat ini.
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($antreanBarang as $b)
                        <div class="flex flex-col justify-between gap-4 rounded-xl border p-4 transition sm:flex-row sm:items-center"
                             :class="selectedBarang === '{{ $b->id_barang }}' ? 'border-blue-500 bg-blue-50/40' : 'border-slate-200 bg-white'">
                            <div class="flex items-start gap-3.5">
                                <img src="{{ route('admin.media.foto-asli', $b->id_barang) }}" alt="{{ $b->nama_barang }}"
                                     class="h-16 w-16 shrink-0 rounded-xl object-cover bg-slate-100">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-slate-500">{{ $b->id_barang }}</span>
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $b->kategori_barang }}</span>
                                    </div>
                                    <p class="mt-1 font-display text-base font-bold text-slate-900">{{ $b->nama_barang }}</p>
                                    <p class="text-xs text-slate-600">{{ $b->lokasi?->nama_gedung }} &bull; Penemu: {{ $b->penemu?->nama_lengkap }}</p>
                                    <p class="text-[11px] text-slate-500">Dilaporkan: {{ $b->waktu_lapor->format('d M Y, H:i') }}</p>
                                </div>
                            </div>

                            <button type="button"
                                    @click="selectedBarang = '{{ $b->id_barang }}'; selectedNama = '{{ addslashes($b->nama_barang) }}'"
                                    class="shrink-0 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                                Terima ke Loker
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Form Serah Terima Tahap 1 -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-5 self-start">
            <h2 class="font-display text-lg font-bold text-slate-900">Berita Acara Tahap 1</h2>
            <p class="mt-1 text-xs text-slate-500">Catat penerimaan barang fisik dari penemu dan tempatkan ke loker kosong yang tersedia.</p>

            <form method="POST" action="{{ route('admin.serah-terima.tahap1.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="id_barang" class="block text-sm font-medium text-slate-700">Barang Temuan</label>
                    <select id="id_barang" name="id_barang" x-model="selectedBarang" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Barang Antrean --</option>
                        @foreach ($antreanBarang as $b)
                            <option value="{{ $b->id_barang }}">{{ $b->id_barang }} — {{ $b->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="id_loker" class="block text-sm font-medium text-slate-700">Loker Tersedia (Kosong)</label>
                    <select id="id_loker" name="id_loker" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Loker Kosong --</option>
                        @foreach ($lokerKosong as $l)
                            <option value="{{ $l->id_loker }}" @selected(old('id_loker') === $l->id_loker)>
                                {{ $l->kode_loker }} &mdash; {{ $l->posko?->nama_posko }}
                            </option>
                        @endforeach
                    </select>
                    @if ($lokerKosong->isEmpty())
                        <p class="mt-1 text-xs text-rose-600">Tidak ada loker kosong. Tambahkan loker baru atau proses barang selesai.</p>
                    @endif
                </div>

                <div>
                    <label for="foto_bukti" class="block text-sm font-medium text-slate-700">Foto Bukti Penitipan</label>
                    <input id="foto_bukti" type="file" name="foto_bukti" accept="image/jpeg,image/png,image/webp" required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                </div>

                <div>
                    <label for="catatan_berita_acara" class="block text-sm font-medium text-slate-700">Catatan Berita Acara</label>
                    <textarea id="catatan_berita_acara" name="catatan_berita_acara" rows="3" required
                              placeholder="Contoh: Barang diterima dalam kondisi baik oleh petugas posko."
                              class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">{{ old('catatan_berita_acara') }}</textarea>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                    Simpan Berita Acara Tahap 1
                </button>
            </form>
        </section>
    </div>

    <!-- Riwayat Tahap 1 -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="font-display text-lg font-bold text-slate-900">Riwayat Serah Terima Tahap 1 Terbaru</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">ID Berita Acara</th>
                        <th class="px-6 py-3.5">Barang</th>
                        <th class="px-6 py-3.5">Loker &amp; Posko</th>
                        <th class="px-6 py-3.5">Petugas</th>
                        <th class="px-6 py-3.5">Catatan</th>
                        <th class="px-6 py-3.5 text-right">Bukti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($riwayatTahap1 as $st)
                        <tr>
                            <td data-label="ID Berita Acara" class="px-6 py-4 font-mono text-xs font-semibold text-slate-700">{{ $st->id_serah_terima }}</td>
                            <td data-label="Barang" class="px-6 py-4">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $st->barangTemuan?->nama_barang }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $st->id_barang }}</p>
                                </div>
                            </td>
                            <td data-label="Loker &amp; Posko" class="px-6 py-4 text-xs text-slate-600">
                                {{ $st->barangTemuan?->loker?->kode_loker ?? '-' }} &bull; {{ $st->barangTemuan?->loker?->posko?->nama_posko ?? '-' }}
                            </td>
                            <td data-label="Petugas" class="px-6 py-4 text-xs text-slate-700">
                                <div class="min-w-0">
                                    <p>{{ $st->admin?->nama_lengkap }}</p>
                                    <p class="text-slate-500">{{ $st->waktu_serah_terima->format('d M Y H:i') }}</p>
                                </div>
                            </td>
                            <td data-label="Catatan" class="px-6 py-4 text-xs text-slate-600">{{ $st->catatan_berita_acara }}</td>
                            <td data-label="Bukti" class="tk-cell-actions px-6 py-4 text-right">
                                <a href="{{ route('admin.media.serah-terima', $st->id_serah_terima) }}" target="_blank"
                                   class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50">
                                    Lihat Foto
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada riwayat Serah Terima Tahap 1.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
