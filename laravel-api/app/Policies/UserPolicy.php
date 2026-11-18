<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->tokenCan('user:read');
    }

    public function view(User $actor, User $subject): bool
    {
        return $actor->tokenCan('user:read')
            || ($actor->is($subject) && $actor->tokenCan('user:own:read'));
    }

    public function viewProducts(User $actor, User $subject): bool
    {
        return $actor->tokenCan('user:read')
            || ($actor->is($subject) && $actor->tokenCan('user:own:read'));
    }

    public function create(User $actor): bool
    {
        return $actor->tokenCan('user:create');
    }

    public function update(User $actor, User $subject): bool
    {
        return $actor->tokenCan('user:update')
            || ($actor->is($subject) && $actor->tokenCan('user:own:update'));
    }

    public function delete(User $actor, User $subject): bool
    {
        return ! $actor->is($subject) && $actor->tokenCan('user:delete');
    }
}
