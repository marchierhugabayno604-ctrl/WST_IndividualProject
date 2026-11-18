<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureJwtTokenVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('api');
        $user = $request->user('api');

        if (! $user) {
            return ApiResponse::error('UNAUTHENTICATED', 'Unauthenticated.', 401);
        }

        try {
            $tokenVersion = $guard->payload()->get('token_version');
        } catch (Throwable) {
            return ApiResponse::error('INVALID_TOKEN', 'The access token is invalid.', 401);
        }

        if ((int) $tokenVersion !== (int) $user->token_version) {
            return ApiResponse::error('TOKEN_REVOKED', 'The access token is no longer valid.', 401);
        }

        return $next($request);
    }
}