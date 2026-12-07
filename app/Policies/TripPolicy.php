<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Trip;
use App\Models\User;

class TripPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function update(User $user, Trip $trip): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN)
            && $user->operator_id !== null
            && (int) $trip->operator_id === (int) $user->operator_id;
    }

    public function delete(User $user, Trip $trip): bool
    {
        return $this->update($user, $trip);
    }
}
