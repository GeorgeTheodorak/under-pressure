<?php

namespace App\Services\Combat;

use App\Models\User;
use App\Services\Character\CharacterLevelService;
use Illuminate\Support\Facades\DB;

class CombatStatsService
{
    public function __construct(
        private CharacterLevelService $levels
    ) {}

    /**
     * Πόντοι που «αναλογούν» στο επίπεδο: (επίπεδο − 1) = συνολικές αυξήσεις που μπορείς να μοιράσεις στα 3 stats (από 1).
     */
    public function totalPointsBudget(User $user): int
    {
        $level = $this->levels->progressForUser($user)['level'];

        return max(0, $level - 1);
    }

    /**
     * Πόντοι ήδη «δαπανημένοι» σε +stat (κάθε stat ξεκινά από 1).
     */
    public function spentPoints(User $user): int
    {
        $s = max(1, (int) $user->stat_stamina);
        $t = max(1, (int) $user->stat_strength);
        $a = max(1, (int) $user->stat_agility);

        return ($s - 1) + ($t - 1) + ($a - 1);
    }

    public function unspentPoints(User $user): int
    {
        return max(0, $this->totalPointsBudget($user) - $this->spentPoints($user));
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function allocateOne(User $user, string $stat): array
    {
        if (! in_array($stat, ['stamina', 'strength', 'agility'], true)) {
            return ['ok' => false, 'message' => 'Άκυρο στατιστικό.'];
        }

        if ($this->unspentPoints($user) < 1) {
            return ['ok' => false, 'message' => 'Δεν έχεις διαθέσιμους πόντους (ανέβα επίπεδο με XP παρουσιών).'];
        }

        return DB::transaction(function () use ($user, $stat): array {
            /** @var User $u */
            $u = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $levels = app(CharacterLevelService::class);
            $level = $levels->progressForUser($u)['level'];
            $budget = max(0, $level - 1);
            $s = max(1, (int) $u->stat_stamina);
            $t = max(1, (int) $u->stat_strength);
            $ag = max(1, (int) $u->stat_agility);
            $spent = ($s - 1) + ($t - 1) + ($ag - 1);
            if ($budget - $spent < 1) {
                return ['ok' => false, 'message' => 'Δεν έχεις πλέον πόντους.'];
            }

            $col = match ($stat) {
                'stamina' => 'stat_stamina',
                'strength' => 'stat_strength',
                default => 'stat_agility',
            };

            $u->forceFill([
                $col => min(255, (int) $u->{$col} + 1),
            ])->save();

            $labels = [
                'stamina' => 'Αντοχή',
                'strength' => 'Δύναμη',
                'agility' => 'Ευελιξία',
            ];

            return ['ok' => true, 'message' => '+1 '.$labels[$stat].'.'];
        });
    }

    /**
     * @return array{stamina: int, strength: int, agility: int, unspent: int}
     */
    public function snapshot(User $user): array
    {
        return [
            'stamina' => max(1, (int) $user->stat_stamina),
            'strength' => max(1, (int) $user->stat_strength),
            'agility' => max(1, (int) $user->stat_agility),
            'unspent' => $this->unspentPoints($user),
        ];
    }

    public function dodgeChance(User $user): float
    {
        $a = max(1, (int) $user->stat_agility);
        $per = (float) config('combat.dodge_per_agility', 0.02);
        $max = (float) config('combat.dodge_max', 0.38);

        return min($max, $a * $per);
    }
}
