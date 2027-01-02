@extends('layouts.panel')

@section('title', 'Klaim Non-Mahasiswa | LostFound Campus')
@section('header', 'Input Klaim Non-Mahasiswa (Umum)')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-8">
        <div class="mb-6">
            <span class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-800">
                Layanan Tamu &amp; Masyarakat Umum
            </span>
            <h2 class="mt-3 font-display text-xl font-bold text-slate-900">Catat Klaim Pemilik Non-Mahasiswa</h2>
            <p class="mt-1 text-sm text-slate-600">
                Formulir pencatatan klaim barang temuan untuk tamu, pengemudi ojol, kurir, atau pengunjung non-mahasiswa menggunakan KTP/SIM.
            </p>
        </div>

        @if ($barangList->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-600">
                Tidak ada barang berstatus <em>Tersedia di Posko</em> yang dapat diklaim saat ini.
            </div>
        @else
            <form method="POST" action="{{ route('admin.klaim.manual.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="id_barang" class="block text-sm font-medium text-slate-700">Barang Temuan yang Diklaim</label>
                    <select id="id_barang" name="id_barang" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Barang Tersedia di Posko --</option>
                        @foreach ($barangList as $b)
                            <option value="{{ $b->id_barang }}" @selected(old('id_barang') === $b->id_barang)>
                                {{ $b->id_barang }} — {{ $b->nama_barang }} (Loker {{ $b->loker?->kode_loker ?? '-' }} | {{ $b->lokasi?->nama_gedung }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nama_pengklaim_umum" class="block text-sm font-medium text-slate-700">Nama Lengkap (Sesuai KTP/SIM)</label>
                        <input id="nama_pengklaim_umum" type="text" name="nama_pengklaim_umum" value="{{ old('nama_pengklaim_umum') }}" required maxlength="120"
                               placeholder="Contoh: Agus Santoso (Driver Ojol)"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                    </div>
                    <div>
                        <label for="no_hp_umum" class="block text-sm font-medium text-slate-700">Nomor HP Aktif</label>
                        <input id="no_hp_umum" type="text" name="no_hp_umum" value="{{ old('no_hp_umum') }}" required maxlength="20"
                               placeholder="08560000099"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="jenis_identitas" class="block text-sm font-medium text-slate-700">Jenis Identitas</label>
                        <select id="jenis_identitas" name="jenis_identitas" required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                            <option value="KTP" @selected(old('jenis_identitas') === 'KTP')>KTP</option>
                            <option value="SIM" @selected(old('jenis_identitas') === 'SIM')>SIM</option>
                        </select>
                    </div>
                    <div>
                        <label for="nomor_identitas" class="block text-sm font-medium text-slate-700">Nomor KTP / SIM</label>
                        <input id="nomor_identitas" type="text" name="nomor_identitas" value="{{ old('nomor_identitas') }}" required maxlength="30"
                               placeholder="3404011205950002"
                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                    </div>
                </div>

                <div>
                    <label for="jawaban_pengklaim" class="block text-sm font-medium text-slate-700">Jawaban Verifikasi / Ciri Spesifik yang Disebutkan Pemilik</label>
                    <textarea id="jawaban_pengklaim" name="jawaban_pengklaim" rows="3" required
                              placeholder="Catat jawaban pemilik terhadap pertanyaan rahasia barang..."
                              class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">{{ old('jawaban_pengklaim') }}</textarea>
                </div>

                <div class="flex flex-wrap justify-end gap-3 pt-2">
                    <a href="{{ route('admin.klaim.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">
                        Kembali
                    </a>
                    <button type="submit" class="rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                        Catat Klaim Non-Mahasiswa
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
