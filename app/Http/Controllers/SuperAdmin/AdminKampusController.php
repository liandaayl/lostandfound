<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Kampus;
use App\Models\Pengguna;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminKampusController extends Controller
{
    public function index(): View
    {
        $adminList = Pengguna::with('kampus')
            ->where('role', 'AdminKampus')
            ->orderBy('id_kampus')
            ->orderBy('nama_lengkap')
            ->paginate(7)
            ->withQueryString();

        $kampusList = Kampus::orderBy('nama_kampus')->get();

        return view('superadmin.admin-kampus', [
            'adminList' => $adminList,
            'kampusList' => $kampusList,
        ]);
    }

    public function store(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'nim_nip' => ['required', 'string', 'max:30'],
            'no_hp' => ['required', 'string', 'max:20'],
            'id_kampus' => ['required', 'exists:kampus,id_kampus'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        try {
            Pengguna::create([
                'id_pengguna' => $idGenerator->generate('pengguna'),
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'nim_nip' => trim($validated['nim_nip']),
                'no_hp' => trim($validated['no_hp']),
                'role' => 'AdminKampus',
                'id_kampus' => $validated['id_kampus'],
            ]);
        } catch (QueryException $e) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('superadmin.admin-kampus.index')
            ->with('success', 'Akun Admin Kampus berhasil diterbitkan.');
    }

    public function update(
        Request $request,
        string $id,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $admin = Pengguna::where('id_pengguna', $id)
            ->where('role', 'AdminKampus')
            ->firstOrFail();

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'nim_nip' => ['required', 'string', 'max:30'],
            'no_hp' => ['required', 'string', 'max:20'],
            'id_kampus' => ['required', 'exists:kampus,id_kampus'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $payload = [
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'email' => strtolower(trim($validated['email'])),
            'nim_nip' => trim($validated['nim_nip']),
            'no_hp' => trim($validated['no_hp']),
            'id_kampus' => $validated['id_kampus'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        try {
            $admin->update($payload);
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('superadmin.admin-kampus.index')
            ->with('success', 'Data Admin Kampus berhasil diperbarui.');
    }

    public function destroy(string $id, DbExceptionTranslator $translator): RedirectResponse
    {
        $admin = Pengguna::where('id_pengguna', $id)
            ->where('role', 'AdminKampus')
            ->firstOrFail();

        try {
            $admin->delete();
        } catch (QueryException $e) {
            return back()->with('error', $translator->toUserMessage($e));
        }

        return redirect()->route('superadmin.admin-kampus.index')
            ->with('success', 'Akun Admin Kampus berhasil dihapus.');
    }
}
