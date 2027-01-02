@php
    use App\Support\DomainKategori;
@endphp
@extends('layouts.panel')

@section('title', 'Penanganan Masa Simpan & Dokumen | Admin Posko')
@section('header', 'Penanganan Masa Simpan & Dokumen')

@section('content')
<div class="space-y-8"
     x-data="{
         retensiModal: false,
         selected: null,
         openRetensi(item) {
             this.selected = item;
             this.retensiModal = true;
         }
     }">

    <!-- Info Kebijakan Retensi -->
    <div class="rounded-2xl border border-cyan-200 bg-cyan-50/70 p-5 text-sm text-cyan-950">
        <p class="font-display font-bold text-cyan-900">Kebijakan Masa Simpan Dokumen &amp; Dompet</p>
        <p class="mt-1 text-xs leading-relaxed">
            Barang berkategori <strong>Dokumen &amp; Identitas</strong> serta <strong>Dompet &amp; Kartu</strong> dilarang untuk <strong>Dihibahkan</strong> atau <strong>Dimusnahkan</strong>. Petugas hanya dapat memilih <strong>Diserahkan ke Instansi</strong> atau <strong>Diarsipkan</strong>, dan loker akan dikosongkan otomatis setelah status disimpan.
        </p>
    </div>

    <!-- Antrean Jatuh Tempo Retensi -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="font-display text-lg font-bold text-slate-900">Barang Melewati Batas Masa Simpan (Sisa &le; 0 Hari)</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Barang</th>
                        <th class="px-6 py-3.5">Kategori &amp; Sifat</th>
                        <th class="px-6 py-3.5">Loker &amp; Posko</th>
                        <th class="px-6 py-3.5">Sisa Hari</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($expiredList as $item)
                        @php
                            $isSensitif = DomainKategori::isSensitif($item->kategori_barang);
                            $payload = [
                                'id_barang' => $item->id_barang,
                                'nama_barang' => $item->nama_barang,
                                'kategori_barang' => $item->kategori_barang,
                                'is_sensitif' => $isSensitif,
                                'allowed' => DomainKategori::allowedRetensiStatuses($item->kategori_barang),
                            ];
                        @endphp
                        <tr>
                            <td data-label="Barang" class="px-6 py-4">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $item->nama_barang }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->id_barang }} &bull; Lapor {{ $item->waktu_lapor->format('d M Y') }}</p>
                                </div>
                            </td>
                            <td data-label="Kategori" class="px-6 py-4">
                                <div class="min-w-0">
                                    <span class="text-xs font-semibold text-slate-800">{{ $item->kategori_barang }}</span>
                                    @if ($isSensitif)
                                        <span class="mt-1 block w-fit rounded-full border border-cyan-200 bg-cyan-50 px-2 py-0.5 text-[11px] font-semibold text-cyan-800">
                                            Sensitif (Dilindungi)
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Loker &amp; Posko" class="px-6 py-4 text-xs text-slate-600">
                                {{ $item->loker?->kode_loker ?? '-' }} &bull; {{ $item->loker?->posko?->nama_posko ?? '-' }}
                            </td>
                            <td data-label="Sisa Hari" class="px-6 py-4">
                                <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                    {{ $item->sisa_hari }} hari
                                </span>
                            </td>
                            <td data-label="Aksi" class="tk-cell-actions px-6 py-4 text-right">
                                <button type="button" @click='openRetensi(@json($payload))'
                                        class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                                    Proses Retensi
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">
                                Belum ada barang yang melewati batas masa simpan saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Monitoring Barang Aktif -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="font-display text-lg font-bold text-slate-900">Monitoring Masa Simpan Barang Tersedia di Posko</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Barang</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Loker</th>
                        <th class="px-6 py-3.5">Sisa Masa Simpan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($activeMonitoring as $item)
                        <tr>
                            <td data-label="Barang" class="px-6 py-3.5">
                                <div class="min-w-0">
                                    <span class="font-semibold text-slate-900">{{ $item->nama_barang }}</span>
                                    <span class="ml-2 font-mono text-xs text-slate-500">{{ $item->id_barang }}</span>
                                </div>
                            </td>
                            <td data-label="Kategori" class="px-6 py-3.5 text-xs text-slate-700">{{ $item->kategori_barang }}</td>
                            <td data-label="Loker" class="px-6 py-3.5 text-xs text-slate-600">{{ $item->loker?->kode_loker ?? '-' }} ({{ $item->loker?->posko?->nama_posko ?? '-' }})</td>
                            <td data-label="Sisa Masa Simpan" class="px-6 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $item->sisa_hari <= 5 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                    {{ $item->sisa_hari }} hari tersisa
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500">Tidak ada barang aktif di posko.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Riwayat Retensi -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="font-display text-lg font-bold text-slate-900">Riwayat Barang Telah Diretensi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Barang</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Status Akhir</th>
                        <th class="px-6 py-3.5">Waktu Lapor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($historyList as $h)
                        <tr>
                            <td data-label="Barang" class="px-6 py-3.5">
                                <div class="min-w-0">
                                    <span class="font-semibold text-slate-900">{{ $h->nama_barang }}</span>
                                    <span class="ml-2 font-mono text-xs text-slate-500">{{ $h->id_barang }}</span>
                                </div>
                            </td>
                            <td data-label="Kategori" class="px-6 py-3.5 text-xs text-slate-700">{{ $h->kategori_barang }}</td>
                            <td data-label="Status Akhir" class="px-6 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ DomainKategori::statusBarangBadgeClass($h->status_barang) }}">
                                    {{ $h->status_barang }}
                                </span>
                            </td>
                            <td data-label="Waktu Lapor" class="px-6 py-3.5 text-xs text-slate-500">{{ $h->waktu_lapor->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada barang yang diproses retensi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Modal Proses Retensi -->
    <div x-show="retensiModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="retensiModal = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <template x-if="selected">
                <div>
                    <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                        <div>
                            <span class="font-mono text-xs font-semibold text-slate-500" x-text="selected.id_barang"></span>
                            <h3 class="mt-0.5 font-display text-lg font-bold text-slate-900" x-text="'Proses Retensi: ' + selected.nama_barang"></h3>
                        </div>
                        <button type="button" @click="retensiModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">&times;</button>
                    </div>

                    <template x-if="selected.is_sensitif">
                        <div class="mt-4 rounded-xl border border-cyan-200 bg-cyan-50 p-3.5 text-xs text-cyan-900">
                            <strong>Kategori Sensitif — Dilindungi dari Hibah/Pemusnahan</strong>
                            <p class="mt-1">Kategori <span x-text="selected.kategori_barang"></span> hanya boleh berstatus <em>Diserahkan ke Instansi</em> atau <em>Diarsipkan</em>.</p>
                        </div>
                    </template>

                    <form method="POST" action="{{ route('admin.retensi.proses') }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="id_barang" :value="selected.id_barang">

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Pilih Status Akhir Retensi</label>
                            <select name="status_akhir" required
                                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                                <template x-for="opt in selected.allowed" :key="opt">
                                    <option :value="opt" x-text="opt"></option>
                                </template>
                            </select>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="retensiModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                                Batal
                            </button>
                            <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                Simpan Keputusan Retensi
                            </button>
                        </div>
                    </form>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
