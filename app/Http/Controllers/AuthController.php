<?php

namespace App\Http\Controllers;

use App\Models\Kampus;
use App\Models\Pengguna;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        $intendedUrl = $request->session()->get('url.intended');

        return view('auth.login', [
            'intendedUrl' => $intendedUrl,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
        ], $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $request->session()->regenerate();

        /** @var Pengguna $user */
        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard')
                ->with('success', 'Selamat datang kembali, Super Admin.');
        }

        if ($user->isAdminKampus()) {
            return redirect()->route('admin.dashboard')
                ->with('success', 'Selamat datang di Panel Operasional Posko.');
        }

        return redirect()->intended(route('home'))
            ->with('success', "Berhasil masuk sebagai {$user->nama_lengkap}.");
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): RedirectResponse {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'nim_nip' => ['required', 'string', 'max:30'],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'nim_nip.required' => 'Nomor Induk Mahasiswa (NIM) wajib diisi.',
            'no_hp.required' => 'Nomor HP/WhatsApp aktif wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $atPos = strrpos($email, '@');
        $emailDomain = $atPos !== false ? substr($email, $atPos + 1) : '';

        $kampus = Kampus::all()->first(function (Kampus $item) use ($emailDomain): bool {
            $target = ltrim(strtolower(trim((string) $item->domain_email)), '@');

            return $target !== '' && ($emailDomain === $target || str_ends_with($emailDomain, '.'.$target));
        });

        if (! $kampus) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors([
                    'email' => 'Domain email Anda belum terdaftar sebagai kampus mitra LostFound Campus. Gunakan email resmi kampus Anda.',
                ]);
        }

        try {
            $pengguna = Pengguna::create([
                'id_pengguna' => $idGenerator->generate('pengguna'),
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'nim_nip' => trim($validated['nim_nip']),
                'no_hp' => trim($validated['no_hp']),
                'role' => 'Mahasiswa',
                'id_kampus' => $kampus->id_kampus,
            ]);
        } catch (QueryException $e) {
            $msg = $translator->toUserMessage($e);
            $raw = (string) ($e->errorInfo[2] ?? $e->getMessage());
            $field = str_contains($raw, 'uq_pengguna_nim_nip')
                ? 'nim_nip'
                : (str_contains($raw, 'uq_pengguna_email') ? 'email' : 'register');

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors([$field => $msg])
                ->with('error', $msg);
        }

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('success', "Akun mahasiswa terverifikasi untuk {$kampus->nama_kampus}. Selamat datang, {$pengguna->nama_lengkap}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Anda telah keluar dari sistem.');
    }
}
