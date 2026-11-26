<?php

namespace App\Policies\V1;

use App\Models\MillingRecord;
use App\Models\User;
use App\Permissions\V1\Abilities;

class MillingRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tokenCan(Abilities::ReadMillingRecord);
    }

    public function view(User $user, MillingRecord $millingRecord): bool
    {
        return $user->tokenCan(Abilities::ReadMillingRecord);
    }

    public function create(User $user): bool
    {
        return $user->tokenCan(Abilities::CreateMillingRecord)
            || $user->tokenCan(Abilities::CreateOwnMillingRecord);
    }

    public function createFor(User $user, User $owner): bool
    {
        return ($user->is($owner) && ($user->tokenCan(Abilities::CreateMillingRecord) || $user->tokenCan(Abilities::CreateOwnMillingRecord)))
            || ($user->tokenCan(Abilities::CreateMillingRecord) && $user->tokenCan(Abilities::UpdateUser));
    }

    public function update(User $user, MillingRecord $millingRecord): bool
    {
        return $user->tokenCan(Abilities::UpdateMillingRecord)
            || ($user->id === $millingRecord->user_id && $user->tokenCan(Abilities::UpdateOwnMillingRecord));
    }

    public function replace(User $user, MillingRecord $millingRecord): bool
    {
        return $user->tokenCan(Abilities::ReplaceMillingRecord);
    }

    public function delete(User $user, MillingRecord $millingRecord): bool
    {
        return $user->tokenCan(Abilities::DeleteMillingRecord)
            || ($user->id === $millingRecord->user_id && $user->tokenCan(Abilities::DeleteOwnMillingRecord));
    }
}
