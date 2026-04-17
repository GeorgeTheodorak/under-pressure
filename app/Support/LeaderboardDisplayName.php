<?php

namespace App\Support;

use App\Models\User;

final class LeaderboardDisplayName
{
    public static function forUser(User $user, bool $fullName): string
    {
        if ($fullName) {
            return $user->name;
        }

        $name = trim($user->name);
        if ($name === '') {
            return 'Μαθητής';
        }

        $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
        if ($parts === false || $parts === []) {
            return 'Μαθητής';
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        $first = array_shift($parts);
        $initial = mb_substr(array_pop($parts), 0, 1, 'UTF-8');

        return $first.' '.$initial.'.';
    }
}
