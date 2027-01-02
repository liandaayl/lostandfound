@extends('layouts.panel')

@section('title', 'Audit Log | LostFound Campus')
@section('header', 'Riwayat Audit Log Kampus')

@section('content')
<div class="flex-1 flex flex-col gap-6">
    <form method="GET" action="{{ route('admin.audit-log.index') }}" class="tk-filter-bar flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <select name="aksi" class="w-full sm:w-auto min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <option value="">Semua Jenis Aksi</option>
            @foreach ($jenisAksiList as $j)
                <option value="{{ $j }}" @selected($aksi === $j)>{{ $j }}</option>
            @endforeach
        </select>
        <div class="flex items-center gap-2">
            <button type="submit" class="tk-toolbar-cta inline-flex items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                Filter
            </button>
            @if ($aksi !== '')
                <a href="{{ route('admin.audit-log.index') }}" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="flex-1 flex flex-col justify-between rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tk-mobile-table w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Waktu</th>
                        <th class="px-6 py-3.5">Jenis Aksi</th>
                        <th class="px-6 py-3.5">Barang</th>
                        <th class="px-6 py-3.5">Keterangan</th>
                        <th class="px-6 py-3.5">Aktor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td data-label="Waktu" class="px-6 py-4 whitespace-nowrap text-xs text-slate-500">{{ $log->waktu_log->format('d M Y, H:i:s') }}</td>
                            <td data-label="Jenis Aksi" class="px-6 py-4 whitespace-nowrap">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-800">{{ $log->jenis_aksi }}</span>
                            </td>
                            <td data-label="Barang" class="px-6 py-4">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $log->barangTemuan?->nama_barang }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $log->id_barang }}</p>
                                </div>
                            </td>
                            <td data-label="Keterangan" class="px-6 py-4 text-xs leading-relaxed text-slate-700">{{ $log->keterangan_log }}</td>
                            <td data-label="Aktor" class="px-6 py-4 text-xs text-slate-600">
                                <div class="min-w-0">
                                    @if ($log->aktor)
                                        <p class="font-semibold text-slate-800">{{ $log->aktor->nama_lengkap }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $log->aktor->role }}</p>
                                    @else
                                        <span class="text-slate-400">Sistem</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada catatan audit log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
