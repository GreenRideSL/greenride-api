<?php

namespace App\Policies;

use App\Models\RentalShop;
use App\Models\User;

class RentalShopPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_PROVIDER, User::ROLE_ADMIN);
    }

    public function update(User $user, RentalShop $shop): bool
    {
        return $this->create($user) && $shop->owner_id === $user->id;
    }

    public function delete(User $user, RentalShop $shop): bool
    {
        return $this->update($user, $shop);
    }
}
