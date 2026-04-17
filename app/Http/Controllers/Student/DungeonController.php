<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Character\CharacterLevelService;
use App\Services\Character\CombatLevelService;
use App\Services\Combat\CombatStatsService;
use App\Support\CharacterAppearance;
use App\Services\Dungeon\DungeonBattleService;
use App\Services\Dungeon\DungeonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DungeonController extends Controller
{
    public function show(
        DungeonService $dungeon,
        CombatLevelService $combat,
        CharacterLevelService $levels,
        DungeonBattleService $battle,
        CombatStatsService $stats
    ): View {
        $user = Auth::user();
        $enc = $dungeon->currentEncounter($user);
        $state = $dungeon->getState($user);
        $visitXpUnit = $levels->visitXpUnit();
        $combatBreakdown = $combat->breakdownForUser($user);
        $equippedRows = $dungeon->equippedForDisplay($user);
        $battleState = $battle->getBattleState($user);
        $preview = $battle->previewPlayerDamage($user);
        $hitPct = (int) round(100 * (float) config('combat.hit_chance', 0.5));
        $dodgePct = (int) round(100 * $stats->dodgeChance($user));

        return view('student.dungeon', [
            'page' => 'student-dungeon',
            'title' => 'Dungeon — Under Pressure',
            'meta_description' => 'Μάχη με μπουνιά και κλωτσιά — στατιστικά και dungeon.',
            'user' => $user,
            'character_presets_json' => CharacterAppearance::presetsJson(),
            'character_config_json' => CharacterAppearance::configJson(
                is_array($user->character_config) ? $user->character_config : null
            ),
            'character_base_level' => $combatBreakdown['base_level'],
            'combat_level' => $combatBreakdown['combat_level'],
            'gear_bonus' => $combatBreakdown['gear_bonus'],
            'equipped_rows' => $equippedRows,
            'visit_xp_unit' => $visitXpUnit,
            'enemy_max' => (int) config('dungeon.enemy_max_level', 20),
            'encounter' => $enc,
            'dungeon_points' => (int) $user->dungeon_points,
            'dungeon_state' => $state,
            'flash_fight' => session()->pull('flash_fight'),
            'flash_battle_round' => session()->pull('flash_battle_round'),
            'battle_state' => $battleState,
            'dmg_preview' => $preview,
            'hit_chance_pct' => $hitPct,
            'dodge_chance_pct' => $dodgePct,
            'combat_stats' => $stats->snapshot($user),
        ]);
    }

    public function startBattle(Request $request, DungeonBattleService $battle): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $result = $battle->startBattle($user);

        if ($request->expectsJson()) {
            if (! $result['ok']) {
                return response()->json([
                    'ok' => false,
                    'message' => $result['message'] ?? 'Δεν ξεκίνησε η μάχη.',
                ], 422);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Ξεκίνησε η μάχη.',
                'battle' => $result['battle'],
            ]);
        }

        if (! $result['ok']) {
            return redirect()
                ->route('student.dungeon')
                ->with('flash_fight', [
                    'won' => false,
                    'message' => $result['message'] ?? 'Δεν ξεκίνησε η μάχη.',
                ]);
        }

        return redirect()->route('student.dungeon');
    }

    public function battleTurn(Request $request, DungeonBattleService $battle, DungeonService $dungeon): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'move' => ['required', 'in:punch,kick'],
        ]);

        $user = Auth::user();
        $result = $battle->playerAct($user, $validated['move']);

        if ($request->expectsJson()) {
            if (! $result['ok']) {
                return response()->json([
                    'ok' => false,
                    'message' => $result['message'] ?? 'Σφάλμα.',
                ], 422);
            }

            $user->refresh();
            $json = [
                'ok' => true,
                'message' => $result['message'],
                'finished' => ! empty($result['finished']),
                'won' => $result['won'] ?? null,
                'lines' => $result['lines'] ?? [],
                'last_round' => $result['last_round'] ?? null,
                'log' => $result['log'] ?? [],
                'battle' => $result['battle'] ?? null,
                'dungeon_points' => (int) $user->dungeon_points,
                'dungeon_state' => $dungeon->getState($user),
                'encounter' => $dungeon->currentEncounter($user),
            ];

            if (! empty($result['finished']) && ! empty($result['won'])) {
                $dr = $result['dungeon_result'] ?? [];
                $json['dungeon_result'] = array_merge($dr, [
                    'dungeon_points_total' => (int) $user->dungeon_points,
                    'attendance_points_total' => (int) $user->attendance_points,
                ]);
            } elseif (! empty($result['finished'])) {
                $json['dungeon_result'] = [
                    'message' => 'Ήττα! Η σειρά ξαναρχίζει από την αρχή.',
                    'won' => false,
                ];
            }

            return response()->json($json);
        }

        if (! $result['ok']) {
            return redirect()
                ->route('student.dungeon')
                ->with('flash_fight', [
                    'won' => false,
                    'message' => $result['message'],
                ]);
        }

        $lines = $result['lines'] ?? [];
        $payload = [
            'lines' => $lines,
            'battle' => $result['battle'] ?? null,
        ];

        if (! empty($result['finished'])) {
            if (! empty($result['won'])) {
                $dr = $result['dungeon_result'] ?? [];
                $payload['won'] = true;
                $payload['message'] = $dr['message'] ?? 'Νίκη!';
                $payload['points_earned'] = $dr['points_earned'] ?? 0;
                $payload['bonus_xp'] = $dr['bonus_xp'] ?? 0;
                $payload['run_cleared'] = $dr['run_cleared'] ?? false;
                $payload['base_level'] = $dr['base_level'] ?? 0;
                $payload['gear_bonus'] = $dr['gear_bonus'] ?? 0;
                $payload['combat_level'] = $dr['combat_level'] ?? 0;
                $payload['equipped'] = $dr['equipped'] ?? [];
                $payload['lines'] = $lines;

                return redirect()
                    ->route('student.dungeon')
                    ->with('flash_fight', $payload);
            }

            $payload['won'] = false;
            $payload['message'] = 'Ήττα! Η σειρά ξαναρχίζει από την αρχή.';
            $payload['lines'] = $lines;

            return redirect()
                ->route('student.dungeon')
                ->with('flash_fight', $payload);
        }

        return redirect()
            ->route('student.dungeon')
            ->with('flash_battle_round', $payload);
    }
}
