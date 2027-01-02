@extends('layouts.panel')

@section('title', 'Akun Admin Kampus | LostFound Campus')
@section('header', 'Manajemen Akun Admin Kampus')

@section('content')
<div x-data="{
    ...tkTablePager({{ $adminList->count() }}),
    createModal: {{ $errors->any() && old('_modal') === 'create' ? 'true' : 'false' }},
    editModal: false,
    editItem: { id_pengguna: '', nama_lengkap: '', email: '', nim_nip: '', no_hp: '', id_kampus: '' },
    openEdit(item) {
        this.editItem = Object.assign({}, item);
        this.editModal = true;
    }
}" class="flex-1 flex flex-col">
    <div x-init="initPager($el)" class="flex-1 flex flex-col justify-between rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div>
        <!-- Header Sejajar dengan Tombol Tambah / Terbitkan Akun Admin -->
        <div data-tk-card-header class="tk-card-head-row flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 sm:px-6">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">Daftar Admin Kampus ({{ $adminList->count() }})</h2>
                <p class="mt-0.5 text-xs text-slate-500">Setiap Admin Kampus mengelola posko, loker, dan klaim pada kampusnya sendiri.</p>
            </div>
            <button type="button" @click="createModal = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Terbitkan Akun Admin</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Kampus</th>
                        <th class="px-5 py-3.5">Kontak</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($adminList as $adm)
                        @php
                            $payload = [
                                'id_pengguna' => $adm->id_pengguna,
                                'nama_lengkap' => $adm->nama_lengkap,
                                'email' => $adm->email,
                                'nim_nip' => $adm->nim_nip,
                                'no_hp' => $adm->no_hp,
                                'id_kampus' => $adm->id_kampus,
                            ];
                        @endphp
                        <tr data-tk-row x-show="isRowVisible({{ $loop->index }})">
                            <td data-label="Nama" class="px-5 py-4">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $adm->nama_lengkap }}</p>
                                    <p class="font-mono text-[11px] text-slate-500">{{ $adm->nim_nip }}</p>
                                </div>
                            </td>
                            <td data-label="Email" class="px-5 py-4 text-xs text-slate-700">{{ $adm->email }}</td>
                            <td data-label="Kampus" class="px-5 py-4 text-xs">
                                <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 font-semibold text-blue-700">
                                    {{ $adm->kampus?->nama_kampus ?? '-' }}
                                </span>
                            </td>
                            <td data-label="Kontak" class="px-5 py-4 text-xs text-slate-700">{{ $adm->no_hp }}</td>
                            <td data-label="Aksi" class="tk-cell-actions px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click='openEdit(@json($payload))'
                                            title="Edit Akun Admin"
                                            aria-label="Edit Akun Admin"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <form method="POST" action="{{ route('superadmin.admin-kampus.destroy', $adm->id_pengguna) }}" class="inline"
                                          onsubmit="return confirm('Hapus akun admin ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Hapus Akun Admin"
                                                aria-label="Hapus Akun Admin"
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
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada akun admin kampus terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>

        @include('partials.table-pager')
    </div>

    <!-- Modal Terbitkan Akun Admin -->
    <div x-show="createModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="createModal = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">Terbitkan Akun Admin Kampus</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Buat kredensial petugas posko untuk kampus terkait.</p>
                </div>
                <button type="button" @click="createModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('superadmin.admin-kampus.store') }}" class="mt-5 space-y-3.5">
                @csrf
                <input type="hidden" name="_modal" value="create">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Kampus Tugas</label>
                    <select name="id_kampus" required class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        <option value="">-- Pilih Kampus --</option>
                        @foreach ($kampusList as $k)
                            <option value="{{ $k->id_kampus }}" @selected(old('id_kampus') === $k->id_kampus)>{{ $k->nama_kampus }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nama Petugas</label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required maxlength="120"
                           placeholder="Contoh: Pak Anton (Posko UNY)"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Email Login</label>
                    <input type="email" name="email" value="{{ old('email') }}" required maxlength="150"
                           placeholder="posko@kampus.ac.id"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="tk-modal-grid-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">NIP / Kode Petugas</label>
                        <input type="text" name="nim_nip" value="{{ old('nim_nip') }}" required maxlength="30"
                               placeholder="NIP-POSKO-01"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">No. HP</label>
                        <input type="text" name="no_hp" value="{{ old('no_hp') }}" required maxlength="20"
                               placeholder="08120000004"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div class="tk-modal-grid-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Kata Sandi</label>
                        <input type="password" name="password" required minlength="8"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Konfirmasi</label>
                        <input type="password" name="password_confirmation" required minlength="8"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terbitkan Akun</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Admin -->
    <div x-show="editModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div @click.away="editModal = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-slate-900">Edit Akun Admin Kampus</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Perbarui informasi atau pindahkan penugasan kampus.</p>
                </div>
                <button type="button" @click="editModal = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/superadmin/admin-kampus') }}/' + editItem.id_pengguna" class="mt-5 space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700">Kampus Tugas</label>
                    <select name="id_kampus" x-model="editItem.id_kampus" required class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        @foreach ($kampusList as $k)
                            <option value="{{ $k->id_kampus }}">{{ $k->nama_kampus }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nama Petugas</label>
                    <input type="text" name="nama_lengkap" x-model="editItem.nama_lengkap" required maxlength="120"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Email Login</label>
                    <input type="email" name="email" x-model="editItem.email" required maxlength="150"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="tk-modal-grid-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">NIP / Kode</label>
                        <input type="text" name="nim_nip" x-model="editItem.nim_nip" required maxlength="30"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">No. HP</label>
                        <input type="text" name="no_hp" x-model="editItem.no_hp" required maxlength="20"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Kata Sandi Baru <span class="text-xs text-slate-400">(opsional)</span></label>
                    <input type="password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah"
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
