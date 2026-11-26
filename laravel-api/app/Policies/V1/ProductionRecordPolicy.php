<?php

namespace App\Policies\V1;

use App\Models\ProductionRecord;
use App\Models\User;
use App\Permissions\V1\Abilities;

class ProductionRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tokenCan(Abilities::ReadProductionRecord);
    }

    public function view(User $user, ProductionRecord $productionRecord): bool
    {
        return $user->tokenCan(Abilities::ReadProductionRecord);
    }

    public function create(User $user): bool
    {
        return $user->tokenCan(Abilities::CreateProductionRecord)
            || $user->tokenCan(Abilities::CreateOwnProductionRecord);
    }

    public function createFor(User $user, User $owner): bool
    {
        return ($user->is($owner) && ($user->tokenCan(Abilities::CreateProductionRecord) || $user->tokenCan(Abilities::CreateOwnProductionRecord)))
            || ($user->tokenCan(Abilities::CreateProductionRecord) && $user->tokenCan(Abilities::UpdateUser));
    }

    public function update(User $user, ProductionRecord $productionRecord): bool
    {
        return $user->tokenCan(Abilities::UpdateProductionRecord)
            || ($user->id === $productionRecord->user_id && $user->tokenCan(Abilities::UpdateOwnProductionRecord));
    }

    public function replace(User $user, ProductionRecord $productionRecord): bool
    {
        return $user->tokenCan(Abilities::ReplaceProductionRecord);
    }

    public function delete(User $user, ProductionRecord $productionRecord): bool
    {
        return $user->tokenCan(Abilities::DeleteProductionRecord)
            || ($user->id === $productionRecord->user_id && $user->tokenCan(Abilities::DeleteOwnProductionRecord));
    }
}
