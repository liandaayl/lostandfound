<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PoskoKeamanan;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PoskoController extends Controller
{
    public function index(Request $request): View
    {
        $poskoList = PoskoKeamanan::where('id_kampus', $request->user()->id_kampus)
            ->withCount([
                'loker',
                'loker as loker_kosong_count' => fn ($q) => $q->where('status_loker', 'Kosong'),
            ])
            ->orderBy('nama_posko')
            ->paginate(7)
            ->withQueryString();

        return view('admin.master.posko', [
            'poskoList' => $poskoList,
        ]);
    }

    public function store(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'nama_posko' => ['required', 'string', 'max:100'],
        ], [
            'nama_posko.required' => 'Nama posko keamanan wajib diisi.',
        ]);

        try {
            PoskoKeamanan::create([
                'id_posko' => $idGenerator->generate('posko_keamanan'),
                'nama_posko' => trim($validated['nama_posko']),
                'id_kampus' => $request->user()->id_kampus,
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.posko.index')
            ->with('success', 'Posko keamanan berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $posko = PoskoKeamanan::where('id_posko', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->firstOrFail();

        $validated = $request->validate([
            'nama_posko' => ['required', 'string', 'max:100'],
        ]);

        try {
            $posko->update([
                'nama_posko' => trim($validated['nama_posko']),
            ]);
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.posko.index')
            ->with('success', 'Nama posko keamanan berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id, DbExceptionTranslator $translator): RedirectResponse
    {
        $posko = PoskoKeamanan::where('id_posko', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->firstOrFail();

        try {
            $posko->delete();
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.posko.index')
            ->with('success', 'Posko keamanan berhasil dihapus.');
    }
}
