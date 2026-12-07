<?php

namespace App\Enums;

enum UserRole: string
{
    case PASSENGER = 'passenger';
    case COUNTER_MASTER = 'counter_master';
    case OPERATOR_ADMIN = 'operator_admin';
    case SUPER_ADMIN = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::PASSENGER => 'Passenger',
            self::COUNTER_MASTER => 'Counter Master',
            self::OPERATOR_ADMIN => 'Operator Admin',
            self::SUPER_ADMIN => 'Super Admin',
        };
    }

    public function dashboardPath(): string
    {
        return match ($this) {
            self::PASSENGER => '/passenger/dashboard',
            self::COUNTER_MASTER => '/counter/dashboard',
            self::OPERATOR_ADMIN => '/operator/dashboard',
            self::SUPER_ADMIN => '/admin/dashboard',
        };
    }
}
