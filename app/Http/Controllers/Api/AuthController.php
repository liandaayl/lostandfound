<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Kampus;
use App\Models\Pengguna;
use App\Services\DbExceptionTranslator;
use App\Services\IdGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponses;

    public function register(
        Request $request,
        IdGeneratorService $idGenerator,
        DbExceptionTranslator $translator,
    ): JsonResponse {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'nim_nip' => ['required', 'string', 'max:30'],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'nim_nip.required' => 'NIM wajib diisi.',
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
            return $this->fail(
                'Domain email Anda belum terdaftar sebagai kampus mitra LostFound Campus.',
                422,
                ['email' => ['Domain email belum terdaftar sebagai kampus mitra.']]
            );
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
            return $this->fail($translator->toUserMessage($e), 422);
        }

        $pengguna->load('kampus');
        $issued = ApiToken::issueFor($pengguna, (string) ($validated['device_name'] ?? 'postman'));

        return $this->created([
            'token' => $issued['plain_text_token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['token_model']->expires_at?->toIso8601String(),
            'user' => $pengguna,
        ], "Akun mahasiswa terverifikasi untuk {$kampus->nama_kampus}.");
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = Pengguna::with('kampus')
            ->where('email', strtolower(trim($credentials['email'])))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->fail('Email atau kata sandi tidak sesuai.', 401);
        }

        $issued = ApiToken::issueFor($user, (string) ($credentials['device_name'] ?? 'postman'));

        return $this->ok([
            'token' => $issued['plain_text_token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['token_model']->expires_at?->toIso8601String(),
            'user' => $user,
        ], "Berhasil masuk sebagai {$user->nama_lengkap}.");
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok($request->user()->load('kampus'), 'Profil pengguna aktif.');
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var ApiToken|null $tokenRecord */
        $tokenRecord = $request->attributes->get('current_api_token');

        if ($tokenRecord) {
            $tokenRecord->delete();
        }

        return $this->ok(null, 'Token API berhasil dicabut.');
    }
}
