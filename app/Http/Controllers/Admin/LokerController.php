<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loker;
use App\Models\PoskoKeamanan;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LokerController extends Controller
{
    public function index(Request $request): View
    {
        $idKampus = $request->user()->id_kampus;

        $poskoList = PoskoKeamanan::where('id_kampus', $idKampus)
            ->orderBy('nama_posko')
            ->get();

        $lokerList = Loker::with('posko')
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $idKampus))
            ->orderBy('id_posko')
            ->orderBy('kode_loker')
            ->paginate(7)
            ->withQueryString();

        return view('admin.master.loker', [
            'poskoList' => $poskoList,
            'lokerList' => $lokerList,
        ]);
    }

    public function store(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $idKampus = $request->user()->id_kampus;

        $validated = $request->validate([
            'id_posko' => ['required', 'exists:posko_keamanan,id_posko'],
            'kode_loker' => ['required', 'string', 'max:15'],
        ], [
            'id_posko.required' => 'Posko keamanan wajib dipilih.',
            'kode_loker.required' => 'Kode loker wajib diisi.',
        ]);

        PoskoKeamanan::where('id_posko', $validated['id_posko'])
            ->where('id_kampus', $idKampus)
            ->firstOrFail();

        try {
            Loker::create([
                'id_loker' => $idGenerator->generate('loker'),
                'kode_loker' => trim($validated['kode_loker']),
                'status_loker' => 'Kosong',
                'id_posko' => $validated['id_posko'],
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.loker.index')
            ->with('success', 'Loker baru berhasil ditambahkan dengan status Kosong.');
    }

    public function update(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $idKampus = $request->user()->id_kampus;

        $loker = Loker::where('id_loker', $id)
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $idKampus))
            ->firstOrFail();

        $validated = $request->validate([
            'id_posko' => ['required', 'exists:posko_keamanan,id_posko'],
            'kode_loker' => ['required', 'string', 'max:15'],
        ]);

        PoskoKeamanan::where('id_posko', $validated['id_posko'])
            ->where('id_kampus', $idKampus)
            ->firstOrFail();

        try {
            $loker->update([
                'id_posko' => $validated['id_posko'],
                'kode_loker' => trim($validated['kode_loker']),
            ]);
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.loker.index')
            ->with('success', 'Data loker berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id, DbExceptionTranslator $translator): RedirectResponse
    {
        $loker = Loker::where('id_loker', $id)
            ->whereHas('posko', fn ($q) => $q->where('id_kampus', $request->user()->id_kampus))
            ->firstOrFail();

        if ($loker->status_loker === 'Terisi') {
            return back()->with('error', 'Loker sedang terisi barang dan tidak dapat dihapus.');
        }

        try {
            $loker->delete();
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.loker.index')
            ->with('success', 'Loker berhasil dihapus.');
    }
}
