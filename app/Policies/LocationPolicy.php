<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\User;

class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole(UserRole::SUPER_ADMIN);
    }

    public function create(User $user): bool
    {
        return $user->isRole(UserRole::SUPER_ADMIN);
    }

    public function update(User $user, Location $location): bool
    {
        return $user->isRole(UserRole::SUPER_ADMIN);
    }

    public function delete(User $user, Location $location): bool
    {
        return $user->isRole(UserRole::SUPER_ADMIN);
    }
}
