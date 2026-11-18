<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResetJwtAuthState
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/v1/*')) {
            app('tymon.jwt')->unsetToken();
            app('tymon.jwt.auth')->unsetToken();
            Auth::forgetGuards();
        }

        return $next($request);
    }
}