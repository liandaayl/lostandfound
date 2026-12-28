@extends('layouts.panel')

@section('title', 'Kampus Mitra | LostFound Campus')
@section('header', 'Manajemen Kampus Mitra')

@section('content')
<div x-data="{
    createModal: {{ $errors->any() && old('_modal') === 'create' ? 'true' : 'false' }},
    editModal: false,
    editItem: { id_kampus: '', nama_kampus: '', domain_email: '', alamat_kota: '', batas_simpan_hari: 30 },
    openEdit(item) {
        this.editItem = Object.assign({}, item);
        this.editModal = true;
    }
}">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <!-- Header Sejajar dengan Tombol Tambah Kampus Mitra -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Daftar Kampus Mitra ({{ $kampusList->total() }})</h2>
                <p class="mt-0.5 text-xs text-slate-500">Domain email digunakan untuk memverifikasi pendaftaran mahasiswa kampus terkait.</p>
            </div>
            <button type="button" @click="createModal = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Kampus Mitra</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Nama Kampus</th>
                        <th class="px-5 py-3.5">Domain Email</th>
                        <th class="px-5 py-3.5">Kota</th>
                        <th class="px-5 py-3.5">Masa Simpan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($kampusList as $k)
                        @php
                            $payload = [
                                'id_kampus' => $k->id_kampus,
                                'nama_kampus' => $k->nama_kampus,
                                'domain_email' => $k->domain_email,
                                'alamat_kota' => $k->alamat_kota,
                                'batas_simpan_hari' => $k->batas_simpan_hari,
                            ];
                        @endphp
                        <tr>
                            <td class="px-5 py-4 font-mono text-xs font-semibold text-slate-600">{{ $k->id_kampus }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $k->nama_kampus }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-600">{{ $k->domain_email }}</td>
                            <td class="px-5 py-4 text-xs text-slate-700">{{ $k->alamat_kota }}</td>
                            <td class="px-5 py-4 text-xs font-semibold text-slate-700">{{ $k->batas_simpan_hari }} hari</td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click='openEdit(@json($payload))'
                                            title="Edit Kampus Mitra"
                                            aria-label="Edit Kampus Mitra"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <form method="POST" action="{{ route('superadmin.kampus.destroy', $k->id_kampus) }}" class="inline"
                                          onsubmit="return confirm('Hapus kampus ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Hapus Kampus Mitra"
                                                aria-label="Hapus Kampus Mitra"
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
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada kampus mitra terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.table-pager', ['paginator' => $kampusList])
    </div>

    <!-- Modal Tambah Kampus -->
    <div x-show="createModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="createModal = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">Tambah Kampus Mitra</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Daftarkan perguruan tinggi baru beserta kebijakan masa simpan.</p>
                </div>
                <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('superadmin.kampus.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="create">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nama Kampus</label>
                    <input type="text" name="nama_kampus" value="{{ old('nama_kampus') }}" required maxlength="150"
                           placeholder="Contoh: Universitas Islam Indonesia"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Domain Email Kampus</label>
                    <input type="text" name="domain_email" value="{{ old('domain_email') }}" required maxlength="100"
                           placeholder="Contoh: uii.ac.id"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Kota</label>
                        <input type="text" name="alamat_kota" value="{{ old('alamat_kota') }}" required maxlength="100"
                               placeholder="Yogyakarta"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Masa Simpan (Hari)</label>
                        <input type="number" name="batas_simpan_hari" value="{{ old('batas_simpan_hari', 30) }}" min="7" max="365" required
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Tambah Kampus</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Kampus -->
    <div x-show="editModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="editModal = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">Edit Kampus Mitra</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Perbarui identitas kampus, domain email, atau masa simpan.</p>
                </div>
                <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/superadmin/kampus') }}/' + editItem.id_kampus" class="mt-5 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nama Kampus</label>
                    <input type="text" name="nama_kampus" x-model="editItem.nama_kampus" required maxlength="150"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Domain Email Kampus</label>
                    <input type="text" name="domain_email" x-model="editItem.domain_email" required maxlength="100"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Kota</label>
                        <input type="text" name="alamat_kota" x-model="editItem.alamat_kota" required maxlength="100"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Masa Simpan (Hari)</label>
                        <input type="number" name="batas_simpan_hari" x-model="editItem.batas_simpan_hari" min="7" max="365" required
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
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
