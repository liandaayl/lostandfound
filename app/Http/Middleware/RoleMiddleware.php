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

        if (! $user) {
            return redirect()->guest(route('login'))
                ->with('info', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak. Peran akun Anda tidak diizinkan mengakses halaman ini.');
        }

        return $next($request);
    }
}
