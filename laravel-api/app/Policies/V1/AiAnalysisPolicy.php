<?php

namespace App\Policies\V1;

use App\Models\AiAnalysis;
use App\Models\User;
use App\Permissions\V1\Abilities;

class AiAnalysisPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tokenCan(Abilities::ReadAiAnalysis);
    }

    public function view(User $user, AiAnalysis $aiAnalysis): bool
    {
        return $user->tokenCan(Abilities::ReadAiAnalysis);
    }

    public function create(User $user): bool
    {
        return $user->tokenCan(Abilities::CreateAiAnalysis)
            || $user->tokenCan(Abilities::CreateOwnAiAnalysis);
    }

    public function update(User $user, AiAnalysis $aiAnalysis): bool
    {
        if ($user->tokenCan(Abilities::UpdateAiAnalysis)) {
            return true;
        }

        $ownerId = $aiAnalysis->grainAssessment?->user_id;

        return $ownerId !== null
            && $user->id === $ownerId
            && $user->tokenCan(Abilities::UpdateOwnAiAnalysis);
    }

    public function replace(User $user, AiAnalysis $aiAnalysis): bool
    {
        return $user->tokenCan(Abilities::ReplaceAiAnalysis);
    }

    public function delete(User $user, AiAnalysis $aiAnalysis): bool
    {
        if ($user->tokenCan(Abilities::DeleteAiAnalysis)) {
            return true;
        }

        $ownerId = $aiAnalysis->grainAssessment?->user_id;

        return $ownerId !== null
            && $user->id === $ownerId
            && $user->tokenCan(Abilities::DeleteOwnAiAnalysis);
    }
}
