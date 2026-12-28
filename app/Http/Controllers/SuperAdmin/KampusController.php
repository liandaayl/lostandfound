<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Kampus;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KampusController extends Controller
{
    public function index(): View
    {
        $kampusList = Kampus::withCount(['pengguna', 'poskoKeamanan', 'barangTemuan'])
            ->orderBy('id_kampus')
            ->paginate(7)
            ->withQueryString();

        return view('superadmin.kampus', [
            'kampusList' => $kampusList,
        ]);
    }

    public function store(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'nama_kampus' => ['required', 'string', 'max:150'],
            'domain_email' => ['required', 'string', 'max:100'],
            'alamat_kota' => ['required', 'string', 'max:100'],
            'batas_simpan_hari' => ['required', 'integer', 'min:7', 'max:365'],
        ], [
            'batas_simpan_hari.min' => 'Batas masa simpan minimal 7 hari.',
            'batas_simpan_hari.max' => 'Batas masa simpan maksimal 365 hari.',
        ]);

        $domain = ltrim(strtolower(trim($validated['domain_email'])), '@');

        try {
            Kampus::create([
                'id_kampus' => $idGenerator->generate('kampus'),
                'nama_kampus' => trim($validated['nama_kampus']),
                'domain_email' => $domain,
                'alamat_kota' => trim($validated['alamat_kota']),
                'batas_simpan_hari' => (int) $validated['batas_simpan_hari'],
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('superadmin.kampus.index')
            ->with('success', 'Kampus mitra baru berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $kampus = Kampus::findOrFail($id);

        $validated = $request->validate([
            'nama_kampus' => ['required', 'string', 'max:150'],
            'domain_email' => ['required', 'string', 'max:100'],
            'alamat_kota' => ['required', 'string', 'max:100'],
            'batas_simpan_hari' => ['required', 'integer', 'min:7', 'max:365'],
        ]);

        try {
            $kampus->update([
                'nama_kampus' => trim($validated['nama_kampus']),
                'domain_email' => ltrim(strtolower(trim($validated['domain_email'])), '@'),
                'alamat_kota' => trim($validated['alamat_kota']),
                'batas_simpan_hari' => (int) $validated['batas_simpan_hari'],
            ]);
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('superadmin.kampus.index')
            ->with('success', 'Data kampus mitra berhasil diperbarui.');
    }

    public function destroy(string $id, DbExceptionTranslator $translator): RedirectResponse
    {
        $kampus = Kampus::findOrFail($id);

        try {
            $kampus->delete();
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('superadmin.kampus.index')
            ->with('success', 'Kampus mitra berhasil dihapus.');
    }
}
