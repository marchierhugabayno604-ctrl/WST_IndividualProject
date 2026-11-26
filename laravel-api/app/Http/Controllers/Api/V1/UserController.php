<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\AuthorFilter;
use App\Http\Requests\Api\V1\ReplaceUserRequest;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends APIController
{
    public function index(AuthorFilter $filters): JsonResponse
    {
        $this->authorize('viewAny', User::class);
        $users = User::filter($filters)->paginate(15)->withQueryString();

        return UserResource::collection($users)->response();
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        if (! $this->isAble('store', User::class)) {
            return $this->notAuthorized('You are not authorized to create users.');
        }

        $data = $request->mappedAttributes();
        $data['role'] = $data['is_manager'] ? 'mill_manager' : 'operator';
        $user = User::create($data);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorize('view', $user);
        $relations = [];
        foreach (['products', 'grainAssessments', 'millingRecords', 'productionRecords', 'reports'] as $relation) {
            if ($this->include($relation)) {
                $relations[] = $relation;
            }
        }
        if ($relations !== []) {
            $user->load($relations);
        }

        return (new UserResource($user))->response();
    }

    public function replace(ReplaceUserRequest $request, User $user): JsonResponse
    {
        if (! $this->isAble('replace', $user)) {
            return $this->notAuthorized('You are not authorized to replace this user.');
        }

        $data = $request->mappedAttributes();
        $this->applyManagerStatus($request->user(), $data);
        $user->update($data);
        $this->revokeChangedCredentials($user, $data);

        return (new UserResource($user->refresh()))->response();
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        if (! $this->isAble('update', $user)) {
            return $this->notAuthorized('You are not authorized to update this user.');
        }

        $data = $request->mappedAttributes();
        $this->applyManagerStatus($request->user(), $data);
        $user->update($data);
        $this->revokeChangedCredentials($user, $data);

        return (new UserResource($user->refresh()))->response();
    }

    public function destroy(User $user): JsonResponse
    {
        if (! $this->isAble('destroy', $user)) {
            return $this->notAuthorized('You are not authorized to delete this user.');
        }
        $user->tokens()->delete();
        $user->delete();

        return $this->ok('User successfully deleted');
    }

    private function applyManagerStatus(User $actor, array &$data): void
    {
        if (! array_key_exists('is_manager', $data)) {
            return;
        }
        if ($data['is_manager'] && ! $actor->isAdmin()) {
            throw ValidationException::withMessages([
                'data.attributes.isManager' => ['Only an administrator can assign manager access.'],
            ]);
        }
        $data['role'] = $data['is_manager'] ? 'mill_manager' : 'operator';
    }

    private function revokeChangedCredentials(User $user, array $data): void
    {
        if (array_intersect(['role', 'is_manager', 'password'], array_keys($data)) !== []) {
            $user->forceFill(['token_version' => (int) $user->token_version + 1])->save();
            $user->tokens()->delete();
        }
    }
}
