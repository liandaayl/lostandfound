<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = (string) $request->bearerToken();
        $tokenRecord = ApiToken::findValidToken($bearer);

        if (! $tokenRecord) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak terautentikasi. Sertakan Authorization: Bearer <token> yang valid.',
            ], 401);
        }

        $tokenRecord->forceFill(['last_used_at' => now()])->saveQuietly();

        $user = $tokenRecord->pengguna;
        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);
        $request->attributes->set('current_api_token', $tokenRecord);

        return $next($request);
    }
}
