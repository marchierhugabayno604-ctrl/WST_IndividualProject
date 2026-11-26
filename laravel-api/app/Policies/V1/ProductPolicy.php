<?php

namespace App\Policies\V1;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tokenCan('product:read');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->tokenCan('product:read');
    }

    public function create(User $user): bool
    {
        return $user->tokenCan('product:create');
    }

    public function createFor(User $user, User $owner): bool
    {
        return $user->tokenCan('product:create')
            && ($user->is($owner) || $user->tokenCan('user:update'));
    }

    public function update(User $user, Product $product): bool
    {
        return $user->id === $product->user_id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->tokenCan('product:delete')
            || ($user->id === $product->user_id && $user->tokenCan('product:own:delete'));
    }
}
