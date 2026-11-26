<?php

namespace App\Policies\V1;

use App\Models\User;
use App\Permissions\V1\Abilities;

class UserPolicy
{
    public function viewAny(User $user): bool { return $user->tokenCan(Abilities::ReadUser); }
    public function view(User $user, User $subject): bool
    {
        return $user->tokenCan(Abilities::ReadUser)
            || ($user->is($subject) && $user->tokenCan(Abilities::ReadOwnUser));
    }
    public function store(User $user): bool { return $user->tokenCan(Abilities::CreateUser); }
    public function update(User $user, User $subject): bool
    {
        return $user->tokenCan(Abilities::UpdateUser)
            || ($user->is($subject) && $user->tokenCan(Abilities::UpdateOwnUser));
    }
    public function replace(User $user, User $subject): bool
    {
        return $user->tokenCan(Abilities::ReplaceUser);
    }
    public function destroy(User $user, User $subject): bool
    {
        return ! $user->is($subject) && $user->tokenCan(Abilities::DeleteUser);
    }
}
