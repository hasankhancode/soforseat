<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        if ($user->isRole(UserRole::SUPER_ADMIN)) {
            return true;
        }

        if ($user->isRole(UserRole::OPERATOR_ADMIN) && (int) $booking->operator_id === (int) $user->operator_id) {
            return true;
        }

        if ($user->isRole(UserRole::COUNTER_MASTER) && (int) $booking->operator_id === (int) $user->operator_id) {
            return true;
        }

        return (int) $booking->user_id === (int) $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->isRole(UserRole::SUPER_ADMIN)) {
            return true;
        }

        if ($user->isRole(UserRole::OPERATOR_ADMIN) && (int) $booking->operator_id === (int) $user->operator_id) {
            return true;
        }

        return (int) $booking->user_id === (int) $user->id;
    }
}
