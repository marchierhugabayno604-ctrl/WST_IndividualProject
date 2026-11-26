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
        return $user->tokenCan('product:create') || $user->tokenCan('product:own:create');
    }

    public function createFor(User $user, User $owner): bool
    {
        return ($user->is($owner) && ($user->tokenCan('product:create') || $user->tokenCan('product:own:create')))
            || ($user->tokenCan('product:create') && $user->tokenCan('user:update'));
    }

    public function update(User $user, Product $product): bool
    {
        return $user->tokenCan('product:update')
            || ($user->id === $product->user_id && $user->tokenCan('product:own:update'));
    }

    public function replace(User $user, Product $product): bool
    {
        return $user->tokenCan('product:replace');
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->tokenCan('product:delete')
            || ($user->id === $product->user_id && $user->tokenCan('product:own:delete'));
    }
}