<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($validated + ['role' => 'operator']);
        $token = Auth::guard('api')->login($user);

        return $this->tokenResponse($request, $user, $token, 'Registered successfully', 200);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $guard = Auth::guard('api');
        $token = $guard->attempt($credentials);

        if (! $token) {
            return ApiResponse::error('INVALID_CREDENTIALS', 'Invalid credentials.', 401);
        }

        /** @var User $user */
        $user = $guard->user();

        return $this->tokenResponse($request, $user, $token, 'Login successful');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            (new UserResource(Auth::guard('api')->user()))->resolve($request),
            'User retrieved',
        );
    }

    public function refresh(Request $request): JsonResponse
    {
        $guard = Auth::guard('api');
        $token = $guard->refresh();
        $user = $guard->user();

        return $this->tokenResponse($request, $user, $token, 'Token refreshed');
    }

    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return ApiResponse::success(null, 'Successfully logged out');
    }

    private function tokenResponse(
        Request $request,
        User $user,
        string $token,
        string $message,
        int $status = 200,
    ): JsonResponse {
        return ApiResponse::success([
            'user' => (new UserResource($user))->resolve($request),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
        ], $message, $status);
    }
}