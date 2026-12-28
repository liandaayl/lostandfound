<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GedungLokasi;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GedungController extends Controller
{
    public function index(Request $request): View
    {
        $gedungList = GedungLokasi::where('id_kampus', $request->user()->id_kampus)
            ->withCount(['barangTemuan', 'pengumumanHilang'])
            ->orderBy('nama_gedung')
            ->orderBy('lantai_zona')
            ->paginate(7)
            ->withQueryString();

        return view('admin.master.gedung', [
            'gedungList' => $gedungList,
        ]);
    }

    public function store(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'lantai_zona' => ['required', 'string', 'max:60'],
        ], [
            'nama_gedung.required' => 'Nama gedung wajib diisi.',
            'lantai_zona.required' => 'Lantai/zona wajib diisi.',
        ]);

        try {
            GedungLokasi::create([
                'id_lokasi' => $idGenerator->generate('gedung_lokasi'),
                'nama_gedung' => trim($validated['nama_gedung']),
                'lantai_zona' => trim($validated['lantai_zona']),
                'id_kampus' => $request->user()->id_kampus,
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.gedung.index')
            ->with('success', 'Data gedung/lokasi berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $gedung = GedungLokasi::where('id_lokasi', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->firstOrFail();

        $validated = $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'lantai_zona' => ['required', 'string', 'max:60'],
        ]);

        try {
            $gedung->update([
                'nama_gedung' => trim($validated['nama_gedung']),
                'lantai_zona' => trim($validated['lantai_zona']),
            ]);
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.gedung.index')
            ->with('success', 'Data gedung/lokasi berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id, DbExceptionTranslator $translator): RedirectResponse
    {
        $gedung = GedungLokasi::where('id_lokasi', $id)
            ->where('id_kampus', $request->user()->id_kampus)
            ->firstOrFail();

        try {
            $gedung->delete();
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('admin.master.gedung.index')
            ->with('success', 'Data gedung/lokasi berhasil dihapus.');
    }
}
