<?php

namespace App\Http\Controllers;

use App\Models\BarangTemuan;
use App\Models\Klaim;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KlaimController extends Controller
{
    public function create(Request $request, string $id_barang): View|RedirectResponse
    {
        $barang = BarangTemuan::query()
            ->select([
                'id_barang',
                'nama_barang',
                'kategori_barang',
                'deskripsi_publik',
                'foto_publik',
                'pertanyaan_rahasia',
                'status_barang',
                'waktu_lapor',
                'id_kampus',
                'id_lokasi',
                'id_loker',
                'id_penemu',
            ])
            ->with(['kampus', 'lokasi', 'loker.posko'])
            ->where('id_barang', $id_barang)
            ->firstOrFail();

        if ($barang->id_penemu === $request->user()->id_pengguna) {
            return redirect()->route('barang.detail', $id_barang)
                ->with('error', 'Akun penemu tidak dapat mengajukan klaim untuk barang yang dilaporkannya sendiri.');
        }

        if ($barang->status_barang !== 'Tersedia di Posko') {
            return redirect()->route('barang.detail', $id_barang)
                ->with('info', 'Barang ini sedang dalam proses verifikasi klaim atau sudah tidak tersedia untuk diklaim.');
        }

        $user = $request->user();
        $isLintasKampus = $user->id_kampus !== $barang->id_kampus;

        return view('mahasiswa.ajukan-klaim', [
            'barang' => $barang,
            'isLintasKampus' => $isLintasKampus,
            'user' => $user,
        ]);
    }

    public function store(
        Request $request,
        string $id_barang,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'nomor_identitas' => ['required', 'string', 'max:30'],
            'jawaban_pengklaim' => ['required', 'string', 'max:2000'],
        ], [
            'nomor_identitas.required' => 'Nomor KTM (NIM) wajib diisi untuk verifikasi.',
            'jawaban_pengklaim.required' => 'Jawaban pertanyaan rahasia wajib diisi.',
        ]);

        try {
            $kodeKlaim = DB::transaction(function () use ($request, $id_barang, $validated, $idGenerator): string {
                $barang = BarangTemuan::where('id_barang', $id_barang)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($barang->status_barang !== 'Tersedia di Posko') {
                    throw new \RuntimeException('Barang ini sudah tidak tersedia untuk diajukan klaim.');
                }

                if ($barang->id_penemu === $request->user()->id_pengguna) {
                    throw new \RuntimeException('Akun penemu tidak dapat mengajukan klaim untuk barang yang dilaporkannya sendiri.');
                }

                $kode = $idGenerator->generate('klaim');

                Klaim::create([
                    'kode_klaim' => $kode,
                    'tipe_pengklaim' => 'MAHASISWA',
                    'nama_pengklaim_umum' => null,
                    'no_hp_umum' => null,
                    'jenis_identitas' => 'KTM',
                    'nomor_identitas' => trim($validated['nomor_identitas']),
                    'jawaban_pengklaim' => trim($validated['jawaban_pengklaim']),
                    'status_klaim' => 'Menunggu Verifikasi',
                    'waktu_klaim' => now(),
                    'id_barang' => $barang->id_barang,
                    'id_pengguna' => $request->user()->id_pengguna,
                    'id_admin_verifikator' => null,
                ]);

                return $kode;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('barang.detail', $id_barang)
                ->with('error', $e->getMessage());
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('mahasiswa.aktivitas', ['tab' => 'klaim'])
            ->with('success', "Klaim {$kodeKlaim} berhasil dikirim! Silakan pantau status verifikasi Admin Posko di bawah ini.");
    }
}
