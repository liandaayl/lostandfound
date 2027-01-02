@php
    use App\Support\DomainKategori;
@endphp
@extends('layouts.panel')

@section('title', 'Verifikasi Klaim & Tahap 2 | LostFound Campus')
@section('header', 'Verifikasi Klaim & Serah Terima Tahap 2')

@section('content')
<div class="flex-1 flex flex-col gap-6"
     x-data="{
         verifyModal: false,
         tahap2Modal: false,
         activeKlaim: null,
         openVerify(item) {
             this.activeKlaim = item;
             this.verifyModal = true;
         },
         openTahap2(item) {
             this.activeKlaim = item;
             this.tahap2Modal = true;
         }
     }">

    <!-- Filter & CTA -->
    <div class="tk-filter-bar flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="tk-filter-pills flex flex-wrap items-center gap-2 text-xs font-semibold">
            <a href="{{ route('admin.klaim.index') }}"
               class="inline-flex items-center rounded-xl px-3.5 py-2 {{ $statusFilter === '' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Semua Status
            </a>
            <a href="{{ route('admin.klaim.index', ['status' => 'Menunggu Verifikasi']) }}"
               class="inline-flex items-center rounded-xl px-3.5 py-2 {{ $statusFilter === 'Menunggu Verifikasi' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Menunggu Verifikasi
            </a>
            <a href="{{ route('admin.klaim.index', ['status' => 'Disetujui']) }}"
               class="inline-flex items-center rounded-xl px-3.5 py-2 {{ $statusFilter === 'Disetujui' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Disetujui
            </a>
            <a href="{{ route('admin.klaim.index', ['status' => 'Ditolak']) }}"
               class="inline-flex items-center rounded-xl px-3.5 py-2 {{ $statusFilter === 'Ditolak' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Ditolak
            </a>
        </div>

        <a href="{{ route('admin.klaim.manual') }}"
           class="tk-toolbar-cta inline-flex items-center rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
            + Klaim Non-Mahasiswa
        </a>
    </div>

    <!-- Table Monitoring Klaim -->
    <div class="flex-1 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Kode &amp; Waktu</th>
                        <th class="px-5 py-3.5">Pengklaim</th>
                        <th class="px-5 py-3.5">Barang</th>
                        <th class="px-5 py-3.5">Asal Pengklaim</th>
                        <th class="px-5 py-3.5">Status Klaim</th>
                        <th class="px-5 py-3.5">Berita Acara Ambil</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($klaimList as $item)
                        <tr>
                            <td data-label="Kode &amp; Waktu" class="px-5 py-4 align-top">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-bold text-slate-800">{{ $item->kode_klaim }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($item->waktu_klaim)->format('d M Y H:i') }}</p>
                                </div>
                            </td>
                            <td data-label="Pengklaim" class="px-5 py-4 align-top">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $item->nama_pengklaim }}</p>
                                    <p class="text-xs text-slate-600">{{ $item->asal_instansi_pengklaim }}</p>
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $item->jenis_identitas }}: {{ $item->nomor_identitas }}</p>
                                </div>
                            </td>
                            <td data-label="Barang" class="px-5 py-4 align-top">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $item->nama_barang }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->id_barang }}</p>
                                </div>
                            </td>
                            <td data-label="Asal Pengklaim" class="px-5 py-4 align-top">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ DomainKategori::integrasiBadgeClass($item->status_integrasi) }}">
                                    {{ $item->status_integrasi }}
                                </span>
                            </td>
                            <td data-label="Status Klaim" class="px-5 py-4 align-top">
                                <div class="min-w-0">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ DomainKategori::statusKlaimBadgeClass($item->status_klaim) }}">
                                        {{ $item->status_klaim }}
                                    </span>
                                    @if ($item->admin_verifikator)
                                        <p class="mt-1 text-[11px] text-slate-500">Oleh: {{ $item->admin_verifikator }}</p>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Berita Acara" class="px-5 py-4 align-top text-xs">
                                <div class="min-w-0">
                                    @if ($item->kode_berita_acara_ambil)
                                        <span class="font-mono font-semibold text-emerald-700">{{ $item->kode_berita_acara_ambil }}</span>
                                        <p class="text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($item->waktu_diambil)->format('d M Y H:i') }}</p>
                                        <a href="{{ route('admin.media.serah-terima', $item->kode_berita_acara_ambil) }}" target="_blank"
                                           class="mt-1 inline-block font-semibold text-blue-600 hover:underline">
                                            Foto Bukti &rarr;
                                        </a>
                                    @else
                                        <span class="text-slate-400">Belum diambil</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Aksi" class="tk-cell-actions px-5 py-4 align-top text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <button type="button"
                                            @click='openVerify(@json($item))'
                                            class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ $item->status_klaim === 'Menunggu Verifikasi' ? 'Periksa & Verifikasi' : 'Detail Jawaban' }}
                                    </button>

                                    @if ($item->status_klaim === 'Disetujui' && ! $item->kode_berita_acara_ambil)
                                        <button type="button"
                                                @click='openTahap2(@json($item))'
                                                class="rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                            Serah Terima Ambil
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada pengajuan klaim untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Verifikasi Blind Claim + Foto Asli Privat -->
    <div x-show="verifyModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="verifyModal = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <template x-if="activeKlaim">
                <div>
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                        <div>
                            <span class="font-mono text-xs font-semibold text-blue-600" x-text="activeKlaim.kode_klaim + ' • ' + activeKlaim.status_integrasi"></span>
                            <h3 class="mt-1 font-display text-xl font-bold text-slate-900" x-text="activeKlaim.nama_barang"></h3>
                        </div>
                        <button type="button" @click="verifyModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">&times;</button>
                    </div>

                    <div class="mt-4 grid gap-5 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500">Foto Asli (Privat Admin)</p>
                            <img :src="'{{ url('/admin/media/foto-asli') }}/' + activeKlaim.id_barang"
                                 alt="Foto asli barang"
                                 class="w-full rounded-xl border border-slate-200 object-cover bg-slate-100">
                        </div>
                        <div class="space-y-3 sm:col-span-7 text-sm">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs font-medium text-slate-500">Identitas Pengklaim</p>
                                <p class="font-semibold text-slate-900" x-text="activeKlaim.nama_pengklaim"></p>
                                <p class="text-xs text-slate-600" x-text="activeKlaim.asal_instansi_pengklaim + ' (' + activeKlaim.jenis_identitas + ': ' + activeKlaim.nomor_identitas + ')'"></p>
                            </div>

                            <div class="rounded-xl border border-slate-200 p-3">
                                <p class="text-xs font-semibold text-slate-500">Pertanyaan Rahasia</p>
                                <p class="mt-0.5 text-sm font-medium text-slate-900" x-text="activeKlaim.pertanyaan_rahasia"></p>
                            </div>

                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
                                <p class="text-xs font-semibold text-emerald-800">Jawaban Rahasia (Dari Penemu)</p>
                                <p class="mt-0.5 text-sm font-bold text-emerald-950" x-text="activeKlaim.jawaban_rahasia"></p>
                            </div>

                            <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-3">
                                <p class="text-xs font-semibold text-blue-800">Jawaban Pengklaim</p>
                                <p class="mt-0.5 text-sm font-semibold text-blue-950" x-text="activeKlaim.jawaban_pengklaim"></p>
                            </div>
                        </div>
                    </div>

                    <template x-if="activeKlaim.status_klaim === 'Menunggu Verifikasi'">
                        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                            <form method="POST" :action="'{{ url('/admin/klaim') }}/' + activeKlaim.kode_klaim + '/status'">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_klaim" value="Ditolak">
                                <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                                    Tolak Klaim
                                </button>
                            </form>

                            <form method="POST" :action="'{{ url('/admin/klaim') }}/' + activeKlaim.kode_klaim + '/status'">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_klaim" value="Disetujui">
                                <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Setujui Klaim
                                </button>
                            </form>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- Modal Serah Terima Tahap 2 -->
    <div x-show="tahap2Modal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="tahap2Modal = false" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <template x-if="activeKlaim">
                <div>
                    <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                        <div>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Serah Terima Tahap 2</span>
                            <h3 class="mt-1 font-display text-lg font-bold text-slate-900" x-text="'Penyerahan: ' + activeKlaim.nama_barang"></h3>
                            <p class="text-xs text-slate-500" x-text="'Klaim ' + activeKlaim.kode_klaim + ' — ' + activeKlaim.nama_pengklaim"></p>
                        </div>
                        <button type="button" @click="tahap2Modal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.serah-terima.tahap2.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="kode_klaim" :value="activeKlaim.kode_klaim">
                        <input type="hidden" name="id_barang" :value="activeKlaim.id_barang">

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Foto Bukti Penyerahan ke Pemilik</label>
                            <input type="file" name="foto_bukti" accept="image/jpeg,image/png,image/webp" required
                                   class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Catatan Berita Acara Pengambilan</label>
                            <textarea name="catatan_berita_acara" rows="3" required
                                      placeholder="Contoh: Identitas KTM/KTP asli telah dicek petugas, barang diterima lengkap oleh pemilik."
                                      class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="tahap2Modal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                                Batal
                            </button>
                            <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                Selesaikan &amp; Kosongkan Loker
                            </button>
                        </div>
                    </form>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
