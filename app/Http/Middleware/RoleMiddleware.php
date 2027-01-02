<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $wantsJson = $request->is('api/*') || $request->expectsJson();

        if (! $user) {
            if ($wantsJson) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Silakan masuk terlebih dahulu untuk mengakses endpoint ini.',
                ], 401);
            }

            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        }

        if (! in_array($user->role, $roles, true)) {
            if ($wantsJson) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Peran akun Anda tidak diizinkan mengakses endpoint ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Peran akun Anda tidak diizinkan mengakses halaman ini.');
        }

        return $next($request);
    }
}
