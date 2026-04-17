<?php

namespace App\Services\Character;

use App\Models\User;

class CharacterLevelService
{
    /**
     * XP ανά «μονάδα παρουσίας» για τη σκάλα επιπέδων (συνήθως = μία τυπική παρουσία).
     */
    public function visitXpUnit(): int
    {
        $v = config('character.visit_xp_unit');

        if ($v !== null && $v !== '') {
            return max(1, (int) $v);
        }

        return max(1, (int) config('attendance.points_per_check_in', 10));
    }

    /**
     * Ελάχιστο συνολικό XP για να είσαι τουλάχιστον στο επίπεδο $level (1-based).
     *
     * @return array<int, int> level => min total_xp
     */
    public function cumulativeXpThresholds(): array
    {
        $maxLevel = max(1, (int) config('character.max_level', 99));
        $u = $this->visitXpUnit();
        $increments = config('character.level_visit_increments', [1, 2, 4, 5]);
        if (! is_array($increments)) {
            $increments = [1, 2, 4, 5];
        }
        $defaultInc = max(1, (int) config('character.level_visit_increment_default', 5));

        $thresholds = [1 => 0];
        $cumUnits = 0;

        for ($targetLevel = 2; $targetLevel <= $maxLevel; $targetLevel++) {
            $idx = $targetLevel - 2;
            if ($idx < count($increments)) {
                $cumUnits += max(1, (int) $increments[$idx]);
            } else {
                $cumUnits += $defaultInc;
            }
            $thresholds[$targetLevel] = $cumUnits * $u;
        }

        return $thresholds;
    }

    /**
     * Level is derived from total XP (= attendance_points, ίδιο pool με παρουσίες).
     *
     * @return array{level: int, xp_into_level: int, xp_for_next_level: int, xp_remaining_to_next: int, percent_to_next: float, total_xp: int, visit_xp_unit: int}
     */
    public function progressForUser(User $user): array
    {
        $totalXp = max(0, (int) ($user->attendance_points ?? 0));

        return $this->progressFromTotalXp($totalXp);
    }

    /**
     * @return array{level: int, xp_into_level: int, xp_for_next_level: int, xp_remaining_to_next: int, percent_to_next: float, total_xp: int, visit_xp_unit: int}
     */
    public function progressFromTotalXp(int $totalXp): array
    {
        $totalXp = max(0, $totalXp);
        $maxLevel = max(1, (int) config('character.max_level', 99));
        $thresholds = $this->cumulativeXpThresholds();
        $u = $this->visitXpUnit();

        $level = 1;
        for ($L = 2; $L <= $maxLevel; $L++) {
            if ($totalXp >= ($thresholds[$L] ?? 0)) {
                $level = $L;
            } else {
                break;
            }
        }

        $thresholdCurrent = $thresholds[$level] ?? 0;
        $xpInto = $totalXp - $thresholdCurrent;

        if ($level >= $maxLevel) {
            $prevThreshold = $thresholds[$level - 1] ?? 0;
            $lastSegment = max(1, $thresholdCurrent - $prevThreshold);

            return [
                'level' => $level,
                'xp_into_level' => $xpInto,
                'xp_for_next_level' => $lastSegment,
                'xp_remaining_to_next' => 0,
                'percent_to_next' => 100.0,
                'total_xp' => $totalXp,
                'visit_xp_unit' => $u,
            ];
        }

        $nextThreshold = $thresholds[$level + 1] ?? $thresholdCurrent;
        $segmentSize = max(1, $nextThreshold - $thresholdCurrent);
        $percent = round(100 * $xpInto / $segmentSize, 1);
        $xpRemainingToNext = max(0, $nextThreshold - $totalXp);

        return [
            'level' => $level,
            'xp_into_level' => $xpInto,
            'xp_for_next_level' => $segmentSize,
            'xp_remaining_to_next' => $xpRemainingToNext,
            'percent_to_next' => $percent,
            'total_xp' => $totalXp,
            'visit_xp_unit' => $u,
        ];
    }
}
