<?php

namespace App\Services\Character;

use App\Models\User;
use App\Support\CharacterGear;

class CombatLevelService
{
    public function __construct(
        private CharacterLevelService $levels
    ) {}

    /**
     * @return array{base_level: int, gear_bonus: int, combat_level: int}
     */
    public function breakdownForUser(User $user): array
    {
        $base = $this->levels->progressForUser($user)['level'];
        $config = is_array($user->character_config) ? $user->character_config : [];
        $gear = CharacterGear::normalize($config);
        $bonus = CharacterGear::totalLevelBonus($gear['equipped']);

        return [
            'base_level' => $base,
            'gear_bonus' => $bonus,
            'combat_level' => $base + $bonus,
        ];
    }

    public function combatLevel(User $user): int
    {
        return $this->breakdownForUser($user)['combat_level'];
    }
}
