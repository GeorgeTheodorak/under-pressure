<?php

namespace App\Services\Dungeon;

use App\Models\User;
use App\Services\Character\CharacterLevelService;
use App\Services\Character\CombatLevelService;
use App\Support\CharacterGear;

class DungeonService
{
    public function __construct(
        private CharacterLevelService $levels,
        private CombatLevelService $combat
    ) {}

    /**
     * @return list<array{name: string, level: int}>
     */
    public function enemies(): array
    {
        return config('dungeon.enemies', []);
    }

    public function characterLevel(User $user): int
    {
        return $this->levels->progressForUser($user)['level'];
    }

    public function combatLevel(User $user): int
    {
        return $this->combat->combatLevel($user);
    }

    /**
     * @return list<array{slot: string, slot_label: string, name: string}>
     */
    public function equippedForDisplay(User $user): array
    {
        $gear = CharacterGear::normalize(is_array($user->character_config) ? $user->character_config : []);
        $index = CharacterGear::itemIndex();
        $slotLabels = [
            'weapon' => 'Όπλο',
            'armor' => 'Πανοπλία',
            'head' => 'Κεφαλή',
        ];
        $out = [];
        foreach ($slotLabels as $slot => $label) {
            $id = $gear['equipped'][$slot] ?? null;
            if ($id === null || ! isset($index[$id])) {
                continue;
            }
            $out[] = [
                'slot' => $slot,
                'slot_label' => $label,
                'name' => $index[$id]['name'],
            ];
        }

        return $out;
    }

    /**
     * index = νίκες στην τρέχουσα σειρά (0…29). Επόμενος εχθρός = order[index].
     *
     * @return array{order: list<int>, index: int, best_streak: int, runs_cleared: int}
     */
    public function getState(User $user): array
    {
        $raw = $user->dungeon_state;
        $enemies = $this->enemies();
        $n = count($enemies);
        $defaults = [
            'order' => $n > 0 ? range(0, $n - 1) : [],
            'index' => 0,
            'best_streak' => 0,
            'runs_cleared' => 0,
        ];
        if (! is_array($raw)) {
            return $defaults;
        }

        $order = $this->normalizeOrder($raw['order'] ?? null, $n);
        $idx = (int) ($raw['index'] ?? 0);
        if ($n > 0) {
            $idx = max(0, min($n - 1, $idx));
        } else {
            $idx = 0;
        }

        return [
            'order' => $order,
            'index' => $idx,
            'best_streak' => max(0, (int) ($raw['best_streak'] ?? 0)),
            'runs_cleared' => max(0, (int) ($raw['runs_cleared'] ?? 0)),
        ];
    }

    /**
     * @return array{enemy: array{id: int, name: string, level: int}|null, wave: int, total_waves: int, wins_in_run: int}
     */
    public function currentEncounter(User $user): array
    {
        $state = $this->getState($user);
        $enemies = $this->enemies();
        $total = count($enemies);
        if ($total === 0) {
            return ['enemy' => null, 'wave' => 0, 'total_waves' => 0, 'wins_in_run' => 0];
        }

        $id = $state['order'][$state['index']];
        $row = $enemies[$id] ?? null;
        if ($row === null) {
            return ['enemy' => null, 'wave' => 0, 'total_waves' => $total, 'wins_in_run' => 0];
        }

        return [
            'enemy' => [
                'id' => $id,
                'name' => $row['name'],
                'level' => (int) $row['level'],
            ],
            'wave' => $state['index'] + 1,
            'total_waves' => $total,
            'wins_in_run' => $state['index'],
        ];
    }

    /**
     * Μετά tactical νίκη (μάχη με γύρους): πόντοι dungeon + πρόοδος ουράς.
     *
     * @return array<string, mixed>
     */
    public function fightWinAfterBattle(User $user): array
    {
        $enemies = $this->enemies();
        $n = count($enemies);
        $breakdown = $this->combat->breakdownForUser($user);
        $charLevel = $breakdown['combat_level'];
        $equipped = $this->equippedForDisplay($user);

        if ($n === 0) {
            return [
                'won' => true,
                'message' => 'Νίκη!',
                'points_earned' => 0,
                'bonus_xp' => 0,
                'wins_after' => 0,
                'run_cleared' => false,
                'base_level' => $breakdown['base_level'],
                'gear_bonus' => $breakdown['gear_bonus'],
                'combat_level' => $charLevel,
                'equipped' => $equipped,
            ];
        }

        $state = $this->getState($user);
        $id = $state['order'][$state['index']];
        $enemy = $enemies[$id];
        $enemyLevel = (int) $enemy['level'];

        $pointsBase = (int) config('dungeon.points_base', 8);
        $per = (int) config('dungeon.points_per_enemy_level', 4);
        $bonusXp = (int) config('dungeon.bonus_attendance_xp_per_win', 0);

        $points = $pointsBase + $enemyLevel * $per;
        $user->dungeon_points = (int) $user->dungeon_points + $points;

        $att = null;
        if ($bonusXp > 0) {
            $att = (int) $user->attendance_points + $bonusXp;
        }

        $state['index']++;
        $runCleared = false;
        if ($state['index'] >= $n) {
            $state['best_streak'] = max($state['best_streak'], $n);
            $state['runs_cleared']++;
            $state['index'] = 0;
            $state['order'] = range(0, $n - 1);
            $runCleared = true;
        } else {
            $state['best_streak'] = max($state['best_streak'], $state['index']);
        }

        $this->saveUserDungeon($user, $state, $user->dungeon_points, $att);

        $msg = $runCleared
            ? 'Νίκη! Ολοκλήρωσες και τις '.$n.' μάχες — νέα σειρά!'
            : 'Νίκη! Κέρδισες '.$points.' πόντους dungeon'.($bonusXp > 0 ? ' και '.$bonusXp.' XP παρουσιών.' : '.');

        return [
            'won' => true,
            'message' => $msg,
            'points_earned' => $points,
            'bonus_xp' => $bonusXp,
            'wins_after' => $state['index'],
            'run_cleared' => $runCleared,
            'base_level' => $breakdown['base_level'],
            'gear_bonus' => $breakdown['gear_bonus'],
            'combat_level' => $charLevel,
            'equipped' => $equipped,
        ];
    }

    /**
     * Ήττα σε tactical μάχη: επαναφορά σειράς όπως το παλιό instant-fight.
     */
    public function fightLossReset(User $user): void
    {
        $enemies = $this->enemies();
        $n = count($enemies);
        if ($n === 0) {
            return;
        }

        $state = $this->getState($user);
        $winsBeforeLoss = $state['index'];
        $state['best_streak'] = max($state['best_streak'], $winsBeforeLoss);
        $state['index'] = 0;
        $state['order'] = range(0, $n - 1);

        $this->saveUserDungeon($user, $state, null, null);
    }

    /**
     * @param  array{order: list<int>, index: int, best_streak: int, runs_cleared: int}  $state
     */
    private function saveUserDungeon(User $user, array $state, ?int $dungeonPoints, ?int $attendancePoints): void
    {
        $data = ['dungeon_state' => $state];
        if ($dungeonPoints !== null) {
            $data['dungeon_points'] = $dungeonPoints;
        }
        if ($attendancePoints !== null) {
            $data['attendance_points'] = $attendancePoints;
        }
        $user->forceFill($data)->save();
    }

    /**
     * @return list<int>
     */
    private function normalizeOrder(?array $order, int $n): array
    {
        if ($n <= 0) {
            return [];
        }
        if (! is_array($order) || count($order) !== $n) {
            return range(0, $n - 1);
        }
        $vals = array_map('intval', $order);
        sort($vals);
        $expected = range(0, $n - 1);

        return $vals === $expected ? array_map('intval', $order) : range(0, $n - 1);
    }
}
