<?php

namespace App\Policies\V1;

use App\Models\GrainAssessment;
use App\Models\User;
use App\Permissions\V1\Abilities;

class GrainAssessmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tokenCan(Abilities::ReadGrainAssessment);
    }

    public function view(User $user, GrainAssessment $grainAssessment): bool
    {
        return $user->tokenCan(Abilities::ReadGrainAssessment);
    }

    public function create(User $user): bool
    {
        return $user->tokenCan(Abilities::CreateGrainAssessment)
            || $user->tokenCan(Abilities::CreateOwnGrainAssessment);
    }

    public function createFor(User $user, User $owner): bool
    {
        return ($user->is($owner) && ($user->tokenCan(Abilities::CreateGrainAssessment) || $user->tokenCan(Abilities::CreateOwnGrainAssessment)))
            || ($user->tokenCan(Abilities::CreateGrainAssessment) && $user->tokenCan(Abilities::UpdateUser));
    }

    public function update(User $user, GrainAssessment $grainAssessment): bool
    {
        return $user->tokenCan(Abilities::UpdateGrainAssessment)
            || ($user->id === $grainAssessment->user_id && $user->tokenCan(Abilities::UpdateOwnGrainAssessment));
    }

    public function replace(User $user, GrainAssessment $grainAssessment): bool
    {
        return $user->tokenCan(Abilities::ReplaceGrainAssessment);
    }

    public function delete(User $user, GrainAssessment $grainAssessment): bool
    {
        return $user->tokenCan(Abilities::DeleteGrainAssessment)
            || ($user->id === $grainAssessment->user_id && $user->tokenCan(Abilities::DeleteOwnGrainAssessment));
    }
}
