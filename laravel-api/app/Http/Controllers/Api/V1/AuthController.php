<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginUserRequest;
use App\Http\Requests\Api\RegisterUserRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Traits\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Gives this controller the ok(), success(), and error() response helpers.
    use ApiResponses;

    public function register(RegisterUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create($validated + ['role' => 'operator']);
        $token = Auth::guard('api')->login($user);

        return $this->tokenResponse($request, $user, $token, 'Registered successfully', 200);
    }

    public function login(LoginUserRequest $request): JsonResponse
    {
        $credentials = $request->validated();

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
        return $this->ok(
            'User retrieved',
            (new UserResource(Auth::guard('api')->user()))->resolve($request),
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

        return $this->ok('Successfully logged out');
    }

    private function tokenResponse(
        Request $request,
        User $user,
        string $token,
        string $message,
        int $status = 200,
    ): JsonResponse {
        return $this->success($message, [
            'user' => (new UserResource($user))->resolve($request),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
        ], $status);
    }
}
