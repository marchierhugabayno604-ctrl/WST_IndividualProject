<?php

namespace App\Policies\V1;

use App\Models\Report;
use App\Models\User;
use App\Permissions\V1\Abilities;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tokenCan(Abilities::ReadReport);
    }

    public function view(User $user, Report $report): bool
    {
        return $user->tokenCan(Abilities::ReadReport);
    }

    public function create(User $user): bool
    {
        return $user->tokenCan(Abilities::CreateReport);
    }

    public function createFor(User $user, User $owner): bool
    {
        return $user->tokenCan(Abilities::CreateReport)
            && ($user->is($owner) || $user->tokenCan(Abilities::UpdateUser));
    }

    public function delete(User $user, Report $report): bool
    {
        return $user->tokenCan(Abilities::DeleteReport);
    }
}
