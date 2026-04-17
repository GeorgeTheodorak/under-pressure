<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Character\CharacterLevelService;
use App\Services\Character\CombatLevelService;
use App\Services\Character\EquipmentShopService;
use App\Services\Combat\CombatStatsService;
use App\Support\CharacterAppearance;
use App\Support\CharacterGear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CharacterController extends Controller
{
    public function show(CharacterLevelService $levels, CombatLevelService $combat, CombatStatsService $combatStats): View
    {
        $user = Auth::user();
        $config = $user->character_config;
        if (! is_array($config)) {
            $config = null;
        }

        $formDefaults = CharacterAppearance::normalize($config);

        $presetOptions = $this->presetOptions();
        $gear = CharacterGear::normalize($config);
        $itemsBySlot = $this->itemsGroupedBySlot();
        $maxGearBonus = (int) config('equipment.max_level_bonus_from_gear', 8);

        $dodgeChance = $combatStats->dodgeChance($user);

        return view('student.character', [
            'page' => 'student-character',
            'title' => 'Ο χαρακτήρας μου — Under Pressure',
            'meta_description' => 'Δημιούργησε το εικονίδιό σου, επίπεδο και XP από τις παρουσίες, μαγαζί εξοπλισμού.',
            'user' => $user,
            'visit_xp_unit' => $levels->visitXpUnit(),
            'level_visit_increment_default' => (int) config('character.level_visit_increment_default', 5),
            'combat_stats' => $combatStats->snapshot($user),
            'dodge_pct' => (int) round(100 * $dodgeChance),
            'form_defaults' => $formDefaults,
            'has_character' => $config !== null,
            'level_progress' => $levels->progressForUser($user),
            'combat_breakdown' => $combat->breakdownForUser($user),
            'wallet_coins' => (int) $user->wallet_coins,
            'gear_owned' => $gear['owned'],
            'gear_equipped' => $gear['equipped'],
            'shop_items_by_slot' => $itemsBySlot,
            'max_gear_bonus' => $maxGearBonus,
            'presets' => $presetOptions,
            'presets_json' => CharacterAppearance::presetsJson(),
            'swatch_labels' => CharacterAppearance::swatchLabels(),
            'avatar_variant_labels' => CharacterAppearance::variantLabelsEl(),
            'flash_ok' => session()->pull('flash_ok'),
            'flash_error' => session()->pull('flash_error'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $skins = array_keys(config('character.skin', []));
        $hairs = array_keys(config('character.hair_color', []));
        $shirts = array_keys(config('character.shirt', []));

        $validated = $request->validate([
            'gender' => ['required', Rule::in(['male', 'female'])],
            'skin' => ['required', Rule::in($skins)],
            'hair_color' => ['required', Rule::in($hairs)],
            'shirt' => ['required', Rule::in($shirts)],
            'hair_style' => ['required', 'integer', 'min:0', 'max:7'],
        ]);

        $user = Auth::user();
        $existing = is_array($user->character_config) ? $user->character_config : [];
        $merged = array_merge($existing, [
            'gender' => $validated['gender'],
            'skin' => $validated['skin'],
            'hair_color' => $validated['hair_color'],
            'shirt' => $validated['shirt'],
            'hair_style' => (int) $validated['hair_style'],
        ]);
        $user->forceFill([
            'character_config' => $merged,
        ])->save();

        return redirect()
            ->route('student.character')
            ->with('flash_ok', 'Ο χαρακτήρας σου αποθηκεύτηκε!');
    }

    public function shopBuy(Request $request, EquipmentShopService $shop): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'string', 'max:64'],
        ]);

        $result = $shop->buy(Auth::user(), $validated['item_id']);

        return redirect()
            ->route('student.character')
            ->with($result['ok'] ? 'flash_ok' : 'flash_error', $result['message']);
    }

    public function allocateStat(Request $request, CombatStatsService $stats): RedirectResponse
    {
        $validated = $request->validate([
            'stat' => ['required', Rule::in(['stamina', 'strength', 'agility'])],
        ]);

        $result = $stats->allocateOne(Auth::user(), $validated['stat']);

        return redirect()
            ->route('student.character')
            ->with($result['ok'] ? 'flash_ok' : 'flash_error', $result['message']);
    }

    public function shopEquip(Request $request, EquipmentShopService $shop): RedirectResponse
    {
        $validated = $request->validate([
            'slot' => ['required', Rule::in(['weapon', 'armor', 'head'])],
            'item_id' => ['nullable', 'string', 'max:64'],
        ]);

        $itemId = $validated['item_id'] ?? null;
        if ($itemId === '' || $itemId === 'none') {
            $itemId = null;
        }

        $result = $shop->equip(Auth::user(), $validated['slot'], $itemId);

        return redirect()
            ->route('student.character')
            ->with($result['ok'] ? 'flash_ok' : 'flash_error', $result['message']);
    }

    /**
     * @return array{weapon: list<array<string, mixed>>, armor: list<array<string, mixed>>, head: list<array<string, mixed>>}
     */
    private function itemsGroupedBySlot(): array
    {
        $items = config('equipment.items', []);
        $out = ['weapon' => [], 'armor' => [], 'head' => []];
        foreach ($items as $row) {
            $slot = $row['slot'] ?? '';
            if (isset($out[$slot])) {
                $out[$slot][] = $row;
            }
        }

        return $out;
    }

    /**
     * @return array{skin: array<string, string>, hair_color: array<string, string>, shirt: array<string, string>}
     */
    private function presetOptions(): array
    {
        return [
            'skin' => config('character.skin', []),
            'hair_color' => config('character.hair_color', []),
            'shirt' => config('character.shirt', []),
        ];
    }
}
