<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);
        $includeProducts = $this->wantsProducts($request);
        $query = User::query()->select(['id', 'name', 'email', 'role', 'created_at']);
        if ($includeProducts) {
            $query->with('products');
        }
        $users = $query->orderBy('id')->paginate(15)->withQueryString();

        return ApiResponse::success(UserResource::collection($users)->resolve($request), 'Users retrieved.', 200, [
            'current_page' => $users->currentPage(),
            'per_page' => $users->perPage(),
            'total' => $users->total(),
            'last_page' => $users->lastPage(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['sometimes', 'in:admin,mill_manager,operator'],
        ]);
        $data['role'] = $this->allowedRole($request->user(), $data['role'] ?? 'operator');
        $user = User::create($data);

        return ApiResponse::success((new UserResource($user))->resolve($request), 'User created.', 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorize('view', $user);
        $user->makeHidden(['password', 'remember_token']);
        if ($this->wantsProducts($request)) {
            $user->load('products');
        }

        return ApiResponse::success((new UserResource($user))->resolve($request), 'User retrieved.');
    }

    public function replace(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,mill_manager,operator'],
            'password' => ['sometimes', 'required', 'confirmed', Password::min(8)],
        ]);
        $data['role'] = $this->allowedRole($request->user(), $data['role']);
        $roleChanged = $data['role'] !== $user->role;
        $passwordChanged = isset($data['password']);
        $user->update($data);
        if ($roleChanged || $passwordChanged) {
            $user->forceFill(['token_version' => (int) $user->token_version + 1])->save();
            $user->tokens()->delete();
        }

        return ApiResponse::success((new UserResource($user->refresh()))->resolve($request), 'User replaced.');
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $data = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['sometimes', 'required', 'in:admin,mill_manager,operator'],
            'password' => ['sometimes', 'required', 'confirmed', Password::min(8)],
        ])->validate();
        if (isset($data['role'])) {
            $data['role'] = $this->allowedRole($request->user(), $data['role']);
        }
        $roleChanged = isset($data['role']) && $data['role'] !== $user->role;
        $passwordChanged = isset($data['password']);
        $user->update($data);
        if ($roleChanged || $passwordChanged) {
            $user->forceFill(['token_version' => (int) $user->token_version + 1])->save();
            $user->tokens()->delete();
        }

        return ApiResponse::success((new UserResource($user->refresh()))->resolve($request), 'User updated.');
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);
        $user->tokens()->delete();
        $user->delete();

        return ApiResponse::success(null, 'User deleted.');
    }

    private function wantsProducts(Request $request): bool
    {
        $include = Validator::make($request->query(), ['include' => ['sometimes', 'string', 'max:100']])->validate()['include'] ?? '';
        $includes = array_filter(explode(',', $include));
        $unknown = array_diff($includes, ['products']);
        if ($unknown !== []) {
            throw ValidationException::withMessages(['include' => ['Allowed value: products.']]);
        }

        return in_array('products', $includes, true);
    }

    private function allowedRole(User $actor, string $role): string
    {
        if (! $actor->isAdmin() && $role !== 'operator') {
            throw ValidationException::withMessages(['role' => ['Only an administrator can assign elevated roles.']]);
        }

        return $role;
    }
}
