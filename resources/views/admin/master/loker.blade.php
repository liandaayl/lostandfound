@extends('layouts.panel')

@section('title', 'Manajemen Loker | LostFound Campus')
@section('header', 'Manajemen Loker Penyimpanan')

@section('content')
<div x-data="{
    ...tkTablePager({{ $lokerList->count() }}),
    createModal: {{ $errors->any() && old('_modal') === 'create' ? 'true' : 'false' }},
    editModal: false,
    editItem: { id_loker: '', kode_loker: '', id_posko: '' },
    openEdit(item) {
        this.editItem = Object.assign({}, item);
        this.editModal = true;
    }
}" class="flex-1 flex flex-col">
    <div x-init="initPager($el)" class="flex-1 flex flex-col justify-between rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div>
        <!-- Header Sejajar dengan Tombol Tambah Loker -->
        <div data-tk-card-header class="tk-card-head-row flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 sm:px-6">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Daftar Loker Kampus ({{ $lokerList->count() }})</h2>
                <p class="mt-0.5 text-xs text-slate-500">Loker baru otomatis berstatus Kosong dan diperbarui mengikuti proses penitipan dan pengambilan.</p>
            </div>
            <button type="button" @click="createModal = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Loker</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Kode</th>
                        <th class="px-6 py-3.5">Kode Loker</th>
                        <th class="px-6 py-3.5">Posko Keamanan</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($lokerList as $l)
                        @php
                            $payload = [
                                'id_loker' => $l->id_loker,
                                'kode_loker' => $l->kode_loker,
                                'id_posko' => $l->id_posko,
                            ];
                        @endphp
                        <tr data-tk-row x-show="isRowVisible({{ $loop->index }})">
                            <td data-label="Kode" class="px-6 py-4 font-mono text-xs font-semibold text-slate-600">{{ $l->id_loker }}</td>
                            <td data-label="Kode Loker" class="px-6 py-4 font-bold text-slate-900">{{ $l->kode_loker }}</td>
                            <td data-label="Posko Keamanan" class="px-6 py-4 text-xs text-slate-700">{{ $l->posko?->nama_posko ?? '-' }}</td>
                            <td data-label="Status" class="px-6 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $l->status_loker === 'Kosong' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                                    {{ $l->status_loker }}
                                </span>
                            </td>
                            <td data-label="Aksi" class="tk-cell-actions px-6 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click='openEdit(@json($payload))'
                                            title="Edit Loker"
                                            aria-label="Edit Loker"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <form method="POST" action="{{ route('admin.master.loker.destroy', $l->id_loker) }}" class="inline"
                                          onsubmit="return confirm('Hapus loker ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Hapus Loker"
                                                aria-label="Hapus Loker"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-rose-200 bg-white text-rose-600 transition hover:bg-rose-50 hover:text-rose-700">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada loker terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>

        @include('partials.table-pager')
    </div>

    <!-- Modal Tambah Loker -->
    <div x-show="createModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="createModal = false" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">Tambah Loker Baru</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Loker baru otomatis dibuat dalam status Kosong.</p>
                </div>
                <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.master.loker.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="create">
                <div>
                    <label for="id_posko" class="block text-sm font-medium text-slate-700">Posko Keamanan</label>
                    <select id="id_posko" name="id_posko" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Posko --</option>
                        @foreach ($poskoList as $p)
                            <option value="{{ $p->id_posko }}" @selected(old('id_posko') === $p->id_posko)>{{ $p->nama_posko }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kode_loker" class="block text-sm font-medium text-slate-700">Kode Loker</label>
                    <input id="kode_loker" type="text" name="kode_loker" value="{{ old('kode_loker') }}" required maxlength="15"
                           placeholder="Contoh: A-03 / B-01"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Tambah Loker</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Loker -->
    <div x-show="editModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="editModal = false" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">Edit Loker Penyimpanan</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Perbarui kode loker atau posko penyimpanan.</p>
                </div>
                <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/admin/master/loker') }}/' + editItem.id_loker" class="mt-5 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700">Posko Keamanan</label>
                    <select name="id_posko" x-model="editItem.id_posko" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        @foreach ($poskoList as $p)
                            <option value="{{ $p->id_posko }}">{{ $p->nama_posko }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Kode Loker</label>
                    <input type="text" name="kode_loker" x-model="editItem.kode_loker" required maxlength="15"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
