<?php

namespace App\Support;

class SeedAccounts
{
    public const FORBIDDEN_PASSWORDS = [
        'ChangeMe@2026',
        'password',
        'Password1',
        'admin123',
    ];

    public static function emails(): array
    {
        return [
            'admin@techinclusive.com',
            'mentor@techinclusive.com',
            'mentor2@techinclusive.com',
            'mentor3@techinclusive.com',
            'mentor4@techinclusive.com',
            'mentor5@techinclusive.com',
            'asha.patel@student.test',
            'rohan.mehta@student.test',
            'priya.shah@student.test',
            'jay.trivedi@student.test',
            'diya.parmar@student.test',
        ];
    }

    public static function isForbidden(?string $password): bool
    {
        if ($password === null || $password === '') {
            return true;
        }

        foreach (self::FORBIDDEN_PASSWORDS as $forbidden) {
            if (strcasecmp($forbidden, $password) === 0) {
                return true;
            }
        }

        return false;
    }
}
