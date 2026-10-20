<?php

namespace App\Policies;

use App\Models\RentalBike;
use App\Models\RentalShop;
use App\Models\User;

class RentalBikePolicy
{
    public function create(User $user, RentalShop $shop): bool
    {
        return $shop->is_active && (new RentalShopPolicy)->update($user, $shop);
    }

    public function update(User $user, RentalBike $bike): bool
    {
        return $this->create($user, $bike->shop);
    }

    public function delete(User $user, RentalBike $bike): bool
    {
        return $this->update($user, $bike);
    }
}
