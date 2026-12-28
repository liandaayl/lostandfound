<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Services\DbExceptionTranslator;
use App\Support\DomainKategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RetensiController extends Controller
{
    public function index(Request $request): View
    {
        $idKampus = $request->user()->id_kampus;

        $expiredList = BarangTemuan::query()
            ->select('barang_temuan.*')
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari')
            ->with(['lokasi', 'loker.posko'])
            ->where('id_kampus', $idKampus)
            ->where('status_barang', 'Tersedia di Posko')
            ->whereRaw('fn_sisa_hari_retensi(id_barang) <= 0')
            ->orderBy('waktu_lapor')
            ->get();

        $activeMonitoring = BarangTemuan::query()
            ->select('barang_temuan.*')
            ->selectRaw('fn_sisa_hari_retensi(id_barang) AS sisa_hari')
            ->with(['lokasi', 'loker.posko'])
            ->where('id_kampus', $idKampus)
            ->where('status_barang', 'Tersedia di Posko')
            ->whereRaw('fn_sisa_hari_retensi(id_barang) > 0')
            ->orderByRaw('fn_sisa_hari_retensi(id_barang) ASC')
            ->get();

        $historyList = BarangTemuan::with(['lokasi', 'loker.posko'])
            ->where('id_kampus', $idKampus)
            ->whereIn('status_barang', DomainKategori::STATUS_RETENSI_ALL)
            ->orderByDesc('waktu_lapor')
            ->limit(20)
            ->get();

        return view('admin.retensi', [
            'expiredList' => $expiredList,
            'activeMonitoring' => $activeMonitoring,
            'historyList' => $historyList,
        ]);
    }

    public function prosesRetensi(Request $request, DbExceptionTranslator $translator): RedirectResponse
    {
        $validated = $request->validate([
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'status_akhir' => ['required', Rule::in(DomainKategori::STATUS_RETENSI_ALL)],
        ], [
            'id_barang.required' => 'Barang retensi wajib dipilih.',
            'status_akhir.required' => 'Status akhir retensi wajib dipilih.',
        ]);

        $barang = BarangTemuan::findOrFail($validated['id_barang']);

        if ($barang->id_kampus !== $request->user()->id_kampus) {
            abort(403, 'Akses ditolak: Barang bukan milik kampus Anda.');
        }

        if ($barang->status_barang !== 'Tersedia di Posko') {
            return back()->with('error', 'Hanya barang berstatus Tersedia di Posko yang dapat diproses retensinya.');
        }

        try {
            // Mengandalkan lapisan validasi DB chk_bt_retensi_dokumen (Error 3819) & trigger trg_after_update_retensi_barang
            $barang->update([
                'status_barang' => $validated['status_akhir'],
            ]);
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.retensi.index')
            ->with('success', "Retensi {$barang->id_barang} berhasil diproses menjadi \"{$validated['status_akhir']}\". Loker otomatis dikosongkan dan tercatat di Audit Log.");
    }
}
