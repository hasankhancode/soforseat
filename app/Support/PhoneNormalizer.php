<?php

namespace App\Support;

class PhoneNormalizer
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-\(\)]+/', '', trim($value));

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '+880')) {
            $digits = '0'.substr($digits, 4);
        } elseif (str_starts_with($digits, '880')) {
            $digits = '0'.substr($digits, 3);
        }

        return $digits;
    }

    public static function isValidBdPhone(?string $value): bool
    {
        $normalized = self::normalize($value);

        return $normalized !== null && preg_match('/^01[3-9]\d{8}$/', $normalized) === 1;
    }
}
