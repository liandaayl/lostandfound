@extends('layouts.app')

@section('title', 'Lapor Barang Hilang — LostFound Campus')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-8">
        <div class="mb-6">
            <h1 class="font-display text-2xl font-bold text-slate-900">Pasang Pengumuman Barang Hilang</h1>
            <p class="mt-1 text-sm text-slate-600">
                Foto pengumuman ditampilkan jelas agar sivitas kampus mudah mengenali barang Anda.
            </p>
        </div>

        <form method="POST" action="{{ route('pengumuman.store') }}" enctype="multipart/form-data"
              x-data="{
                  kampusId: '{{ $selectedKampus }}',
                  lokasiId: '{{ old('id_lokasi') }}',
                  lokasiList: {{ Js::from($lokasiList) }},
                  loadingLokasi: false,
                  async loadLokasi() {
                      if (!this.kampusId) { this.lokasiList = []; return; }
                      this.loadingLokasi = true;
                      try {
                          const res = await fetch('{{ url('/api/kampus') }}/' + encodeURIComponent(this.kampusId) + '/lokasi');
                          this.lokasiList = await res.json();
                          if (!this.lokasiList.some(l => l.id_lokasi === this.lokasiId)) {
                              this.lokasiId = '';
                          }
                      } finally {
                          this.loadingLokasi = false;
                      }
                  }
              }"
              class="space-y-5">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="id_kampus" class="block text-sm font-medium text-slate-700">Kampus Lokasi Kehilangan</label>
                    <select id="id_kampus" name="id_kampus" x-model="kampusId" @change="loadLokasi()" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Kampus --</option>
                        @foreach ($kampusList as $k)
                            <option value="{{ $k->id_kampus }}">{{ $k->nama_kampus }} ({{ $k->alamat_kota }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="id_lokasi" class="block text-sm font-medium text-slate-700">
                        Perkiraan Gedung / Lokasi
                        <span x-show="loadingLokasi" x-cloak class="text-xs text-blue-600">(Memuat...)</span>
                    </label>
                    <select id="id_lokasi" name="id_lokasi" x-model="lokasiId" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Gedung / Zona --</option>
                        <template x-for="lok in lokasiList" :key="lok.id_lokasi">
                            <option :value="lok.id_lokasi" x-text="lok.nama_gedung + ' — ' + lok.lantai_zona" :selected="lok.id_lokasi === lokasiId"></option>
                        </template>
                    </select>
                    <p x-show="!loadingLokasi && kampusId && lokasiList.length === 0" x-cloak class="mt-1 text-xs text-amber-700">
                        Kampus ini belum memiliki data gedung/lokasi. Hubungi Admin Kampus terkait.
                    </p>
                    @error('id_lokasi')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama_barang" class="block text-sm font-medium text-slate-700">Nama Barang</label>
                    <input id="nama_barang" type="text" name="nama_barang" value="{{ old('nama_barang') }}" required maxlength="120"
                           placeholder="Contoh: Flashdisk SanDisk 32GB / Jaket Almamater"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                </div>

                <div>
                    <label for="kategori_barang" class="block text-sm font-medium text-slate-700">Kategori Barang</label>
                    <select id="kategori_barang" name="kategori_barang" required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}" @selected(old('kategori_barang') === $kat)>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="perkiraan_waktu_hilang" class="block text-sm font-medium text-slate-700">Perkiraan Waktu Hilang</label>
                    <input id="perkiraan_waktu_hilang" type="datetime-local" name="perkiraan_waktu_hilang"
                           value="{{ old('perkiraan_waktu_hilang', now()->format('Y-m-d\TH:i')) }}"
                           max="{{ now()->format('Y-m-d\TH:i') }}" required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                    @error('perkiraan_waktu_hilang')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="kontak_pelapor" class="block text-sm font-medium text-slate-700">Kontak Pelapor (WhatsApp / HP)</label>
                    <input id="kontak_pelapor" type="text" name="kontak_pelapor"
                           value="{{ old('kontak_pelapor', auth()->user()->no_hp) }}" required maxlength="30"
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
                </div>
            </div>

            <div>
                <label for="deskripsi_detail" class="block text-sm font-medium text-slate-700">Deskripsi Detail Barang</label>
                <textarea id="deskripsi_detail" name="deskripsi_detail" rows="3" required maxlength="2000"
                          placeholder="Jelaskan ciri khas, warna, stiker, atau kronologi terakhir kali barang terlihat."
                          class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">{{ old('deskripsi_detail') }}</textarea>
            </div>

            <div>
                <label for="foto" class="block text-sm font-medium text-slate-700">Foto Jelas Barang / Referensi</label>
                    <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-700">
                    @error('foto')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Foto ini ditampilkan jelas di Papan Pengumuman Hilang (maksimal 5 MB).</p>
                    @enderror
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                <a href="{{ route('home') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    Publikasikan Pengumuman
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
