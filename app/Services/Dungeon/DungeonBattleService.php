<?php

namespace App\Services\Dungeon;

use App\Models\User;
use App\Services\Character\CombatLevelService;
use App\Services\Combat\CombatStatsService;
use Illuminate\Support\Facades\Session;

class DungeonBattleService
{
    private const SESSION_KEY = 'dungeon_battle_v1';

    public function __construct(
        private DungeonService $dungeon,
        private CombatStatsService $stats,
        private CombatLevelService $combatLevel
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function getBattleState(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        $raw = Session::get(self::SESSION_KEY);
        if (! is_array($raw) || (int) ($raw['user_id'] ?? 0) !== (int) $user->getKey()) {
            return null;
        }

        $user->refresh();
        $state = $this->dungeon->getState($user);
        if ((int) ($raw['dungeon_index'] ?? -1) !== (int) $state['index']) {
            Session::forget(self::SESSION_KEY);

            return null;
        }

        return $raw;
    }

    public function clearBattle(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    /**
     * Εμφάνιση ζημιάς δίπλα στα κουμπιά (εκτίμηση αν χτυπήσει).
     *
     * @return array{punch: int, kick: int}
     */
    public function previewPlayerDamage(User $user): array
    {
        return [
            'punch' => $this->computePlayerDamage($user, 'punch'),
            'kick' => $this->computePlayerDamage($user, 'kick'),
        ];
    }

    private function computePlayerDamage(User $user, string $move): int
    {
        $str = max(1, (int) $user->stat_strength);
        $base = (int) config('combat.player_damage_base', 1);
        $mult = $move === 'kick'
            ? (float) config('combat.player_kick_mult', 3)
            : (float) config('combat.player_punch_mult', 2);
        $gear = $this->combatLevel->breakdownForUser($user)['gear_bonus'];
        $g = (float) config('combat.gear_flat_damage_per_bonus', 0.35);

        return max(1, (int) floor($base + $str * $mult + $gear * $g));
    }

    /**
     * Ξεκινά μάχη με τον τρέχοντα εχθρό.
     *
     * @return array{ok: bool, message?: string, battle?: array<string, mixed>}
     */
    public function startBattle(User $user): array
    {
        $enc = $this->dungeon->currentEncounter($user);
        if ($enc['enemy'] === null) {
            return ['ok' => false, 'message' => 'Δεν υπάρχει εχθρός.'];
        }

        $user->refresh();
        $state = $this->dungeon->getState($user);
        $e = $enc['enemy'];
        $enemyLevel = (int) $e['level'];

        $pMax = $this->playerMaxHp($user);
        $eMax = $this->enemyMaxHp($enemyLevel);

        $battle = [
            'user_id' => (int) $user->getKey(),
            'dungeon_index' => (int) $state['index'],
            'enemy_id' => (int) $e['id'],
            'enemy_name' => $e['name'],
            'enemy_level' => $enemyLevel,
            'player_hp' => $pMax,
            'player_max' => $pMax,
            'enemy_hp' => $eMax,
            'enemy_max' => $eMax,
            'log' => [],
            'rounds' => [],
        ];

        Session::put(self::SESSION_KEY, $battle);

        return ['ok' => true, 'battle' => $battle];
    }

    /**
     * @return array{ok: bool, message: string, battle?: array<string, mixed>, finished?: bool, won?: bool, dungeon_result?: array<string, mixed>}
     */
    public function playerAct(User $user, string $move): array
    {
        $move = strtolower($move);
        if (! in_array($move, ['punch', 'kick'], true)) {
            return ['ok' => false, 'message' => 'Άκυρη κίνηση.'];
        }

        $raw = $this->getBattleState($user);
        if ($raw === null) {
            return ['ok' => false, 'message' => 'Δεν υπάρχει ενεργή μάχη. Πάτα «Έναρξη μάχης».'];
        }

        $user->refresh();
        $hitP = (float) config('combat.hit_chance', 0.5);

        $lines = [];
        $roundEntry = [
            'player' => null,
            'enemy' => null,
        ];

        /* --- Γύρος παίκτη --- */
        $pHit = $this->rollHit($hitP);
        $pDmg = 0;
        if ($pHit) {
            $pDmg = $this->playerDamage($user, $move);
            $raw['enemy_hp'] = max(0, (int) $raw['enemy_hp'] - $pDmg);
        }
        $pLine = $this->linePlayer($move, $pHit, $pDmg);
        $lines[] = $pLine;
        $roundEntry['player'] = [
            'move' => $move,
            'hit' => $pHit,
            'damage' => $pDmg,
            'line' => $pLine,
        ];

        if ((int) $raw['enemy_hp'] <= 0) {
            $roundEntry['enemy'] = null;
            $raw['log'] = array_merge($raw['log'] ?? [], $lines);
            $raw['rounds'][] = $roundEntry;
            $dungeonResult = $this->applyPlayerVictory($user);
            Session::forget(self::SESSION_KEY);

            return [
                'ok' => true,
                'message' => 'Νίκη!',
                'finished' => true,
                'won' => true,
                'dungeon_result' => $dungeonResult,
                'lines' => $lines,
                'last_round' => $roundEntry,
                'battle' => $raw,
                'log' => $raw['log'],
            ];
        }

        /* --- Γύρος εχθρού --- */
        $eMove = (mt_rand(0, 1) === 1) ? 'kick' : 'punch';
        $eHit = $this->rollHit($hitP);
        $eDmg = 0;
        $dodged = false;
        if ($eHit) {
            $dodge = $this->stats->dodgeChance($user);
            if ($this->rollHit($dodge)) {
                $dodged = true;
                $eLine = 'Ο εχθρός επιτίθεται — αποφεύγεις (ευελιξία)!';
                $lines[] = $eLine;
                $roundEntry['enemy'] = [
                    'move' => $eMove,
                    'hit' => true,
                    'dodged' => true,
                    'damage' => 0,
                    'line' => $eLine,
                ];
            } else {
                $eDmg = $this->enemyDamage((int) $raw['enemy_level'], $eMove);
                $raw['player_hp'] = max(0, (int) $raw['player_hp'] - $eDmg);
                $eLine = $this->lineEnemy($eMove, true, $eDmg);
                $lines[] = $eLine;
                $roundEntry['enemy'] = [
                    'move' => $eMove,
                    'hit' => true,
                    'dodged' => false,
                    'damage' => $eDmg,
                    'line' => $eLine,
                ];
            }
        } else {
            $eLine = $this->lineEnemy($eMove, false, 0);
            $lines[] = $eLine;
            $roundEntry['enemy'] = [
                'move' => $eMove,
                'hit' => false,
                'dodged' => false,
                'damage' => 0,
                'line' => $eLine,
            ];
        }

        $raw['log'] = array_merge($raw['log'] ?? [], $lines);
        $raw['rounds'][] = $roundEntry;

        if (! $dodged && $eHit && (int) $raw['player_hp'] <= 0) {
            $this->applyPlayerDefeat($user);
            Session::forget(self::SESSION_KEY);

            return [
                'ok' => true,
                'message' => 'Ήττα…',
                'finished' => true,
                'won' => false,
                'lines' => $lines,
                'last_round' => $roundEntry,
                'battle' => $raw,
                'log' => $raw['log'],
            ];
        }

        Session::put(self::SESSION_KEY, $raw);

        return [
            'ok' => true,
            'message' => 'Συνέχισε.',
            'finished' => false,
            'lines' => $lines,
            'last_round' => $roundEntry,
            'battle' => $raw,
            'log' => $raw['log'],
        ];
    }

    private function rollHit(float $probability): bool
    {
        $p = max(0.0, min(1.0, $probability));

        return (mt_rand(0, 10_000) / 10_000) < $p;
    }

    private function playerMaxHp(User $user): int
    {
        $st = max(1, (int) $user->stat_stamina);

        return (int) config('combat.hp_base', 20) + $st * (int) config('combat.hp_per_stamina', 6);
    }

    private function enemyMaxHp(int $enemyLevel): int
    {
        return (int) config('combat.enemy_hp_base', 16) + $enemyLevel * (int) config('combat.enemy_hp_per_level', 4);
    }

    private function playerDamage(User $user, string $move): int
    {
        return $this->computePlayerDamage($user, $move);
    }

    private function enemyDamage(int $enemyLevel, string $move): int
    {
        $core = (float) config('combat.enemy_damage_base', 2) + $enemyLevel * (float) config('combat.enemy_damage_per_level', 1.25);
        $mult = $move === 'kick'
            ? (float) config('combat.enemy_kick_mult', 2.4)
            : (float) config('combat.enemy_punch_mult', 1.6);

        return max(1, (int) floor($core * $mult * 0.45));
    }

    private function linePlayer(string $move, bool $hit, int $dmg): string
    {
        $label = $move === 'kick' ? 'Κλωτσιά' : 'Μπουνιά';
        $ch = (int) round(100 * (float) config('combat.hit_chance', 0.5));
        if (! $hit) {
            return $label.' ('.$ch.'%) — αστοχία.';
        }

        return $label.' ('.$ch.'%) — χτύπημα! −'.$dmg.' ζωή εχθρού.';
    }

    private function lineEnemy(string $move, bool $hit, int $dmg): string
    {
        $label = $move === 'kick' ? 'Κλωτσιά' : 'Μπουνιά';
        $ch = (int) round(100 * (float) config('combat.hit_chance', 0.5));
        if (! $hit) {
            return 'Εχθρός: '.$label.' ('.$ch.'%) — αστοχία.';
        }

        return 'Εχθρός: '.$label.' ('.$ch.'%) — −'.$dmg.' ζωή.';
    }

    /**
     * @return array<string, mixed>
     */
    private function applyPlayerVictory(User $user): array
    {
        return $this->dungeon->fightWinAfterBattle($user);
    }

    private function applyPlayerDefeat(User $user): void
    {
        $this->dungeon->fightLossReset($user);
    }
}
