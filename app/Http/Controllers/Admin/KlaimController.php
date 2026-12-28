<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Models\Klaim;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KlaimController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();
        $namaKampus = $admin->kampus->nama_kampus;
        $statusFilter = trim((string) $request->query('status', ''));

        $query = DB::table('v_monitoring_klaim_admin')
            ->select('v_monitoring_klaim_admin.*')
            ->selectRaw('fn_cek_lintas_kampus(kode_klaim) AS status_integrasi')
            ->where('kampus_lokasi_barang', $namaKampus);

        if (in_array($statusFilter, ['Menunggu Verifikasi', 'Disetujui', 'Ditolak'], true)) {
            $query->where('status_klaim', $statusFilter);
        }

        $klaimList = $query->orderByDesc('waktu_klaim')->get();

        return view('admin.klaim.index', [
            'klaimList' => $klaimList,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function updateStatus(
        Request $request,
        string $kode,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'status_klaim' => ['required', Rule::in(['Disetujui', 'Ditolak'])],
        ]);

        $klaim = Klaim::with('barangTemuan:id_barang,id_kampus')->findOrFail($kode);

        if ($klaim->barangTemuan?->id_kampus !== $request->user()->id_kampus) {
            abort(403, 'Akses ditolak: Klaim bukan untuk barang kampus Anda.');
        }

        if ($klaim->status_klaim !== 'Menunggu Verifikasi') {
            return back()->with('error', 'Klaim ini sudah diverifikasi sebelumnya.');
        }

        try {
            $klaim->update([
                'status_klaim' => $validated['status_klaim'],
                'id_admin_verifikator' => $request->user()->id_pengguna,
            ]);
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        $pesan = $validated['status_klaim'] === 'Disetujui'
            ? "Klaim {$kode} disetujui. Silakan lanjutkan Serah Terima Tahap 2 saat pemilik mengambil barang."
            : "Klaim {$kode} ditolak. Status barang otomatis kembali ke Tersedia di Posko.";

        return redirect()->route('admin.klaim.index')->with('success', $pesan);
    }

    public function createManual(Request $request): View
    {
        $barangList = BarangTemuan::with(['lokasi', 'loker.posko'])
            ->where('id_kampus', $request->user()->id_kampus)
            ->where('status_barang', 'Tersedia di Posko')
            ->orderByDesc('waktu_lapor')
            ->get();

        return view('admin.klaim.manual', [
            'barangList' => $barangList,
        ]);
    }

    public function storeManual(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'id_barang' => ['required', 'exists:barang_temuan,id_barang'],
            'nama_pengklaim_umum' => ['required', 'string', 'max:120'],
            'no_hp_umum' => ['required', 'string', 'max:20'],
            'jenis_identitas' => ['required', Rule::in(['KTP', 'SIM'])],
            'nomor_identitas' => ['required', 'string', 'max:30'],
            'jawaban_pengklaim' => ['required', 'string', 'max:2000'],
        ], [
            'id_barang.required' => 'Barang yang diklaim wajib dipilih.',
            'nama_pengklaim_umum.required' => 'Nama lengkap pemilik non-mahasiswa wajib diisi.',
            'no_hp_umum.required' => 'Nomor HP pemilik wajib diisi.',
            'jenis_identitas.required' => 'Jenis identitas (KTP/SIM) wajib dipilih.',
            'nomor_identitas.required' => 'Nomor KTP/SIM wajib diisi.',
            'jawaban_pengklaim.required' => 'Keterangan/jawaban ciri barang wajib diisi.',
        ]);

        $kodeKlaim = $idGenerator->generate('klaim');

        try {
            DB::statement('CALL sp_input_klaim_non_mahasiswa(?, ?, ?, ?, ?, ?, ?, ?)', [
                $kodeKlaim,
                $validated['id_barang'],
                trim($validated['nama_pengklaim_umum']),
                trim($validated['no_hp_umum']),
                $validated['jenis_identitas'],
                trim($validated['nomor_identitas']),
                trim($validated['jawaban_pengklaim']),
                $request->user()->id_pengguna,
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.klaim.index')
            ->with('success', "Klaim manual non-mahasiswa ({$kodeKlaim}) berhasil dicatat dan siap diverifikasi.");
    }
}
