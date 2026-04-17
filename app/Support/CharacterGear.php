<?php

namespace App\Support;

/**
 * Εξοπλισμός αποθηκεύεται μέσα στο character_config: owned_items, equipped.
 */
final class CharacterGear
{
    /**
     * @param  array<string, mixed>|null  $config
     * @return array{owned: list<string>, equipped: array{weapon: ?string, armor: ?string, head: ?string}}
     */
    public static function normalize(?array $config): array
    {
        $owned = [];
        if (isset($config['owned_items']) && is_array($config['owned_items'])) {
            $owned = array_values(array_filter(array_map('strval', $config['owned_items'])));
        }

        $eq = $config['equipped'] ?? [];
        $equipped = [
            'weapon' => self::slotVal($eq['weapon'] ?? null),
            'armor' => self::slotVal($eq['armor'] ?? null),
            'head' => self::slotVal($eq['head'] ?? null),
        ];

        return ['owned' => $owned, 'equipped' => $equipped];
    }

    private static function slotVal(mixed $v): ?string
    {
        if ($v === null || $v === '' || $v === 'none') {
            return null;
        }

        return is_string($v) ? $v : null;
    }

    /**
     * @return array<string, array{id: string, name: string, slot: string, price: int, level_bonus: int, blurb: string}>
     */
    public static function itemIndex(): array
    {
        $items = config('equipment.items', []);
        $out = [];
        foreach ($items as $row) {
            if (isset($row['id'])) {
                $out[$row['id']] = $row;
            }
        }

        return $out;
    }

    public static function itemById(string $id): ?array
    {
        return self::itemIndex()[$id] ?? null;
    }

    /**
     * Συνολικό level bonus από equip (με πλαφόν).
     */
    public static function totalLevelBonus(array $equipped): int
    {
        $cap = (int) config('equipment.max_level_bonus_from_gear', 8);
        $index = self::itemIndex();
        $sum = 0;
        foreach (['weapon', 'armor', 'head'] as $slot) {
            $id = $equipped[$slot] ?? null;
            if ($id === null || ! isset($index[$id])) {
                continue;
            }
            if (($index[$id]['slot'] ?? '') !== $slot) {
                continue;
            }
            $sum += (int) ($index[$id]['level_bonus'] ?? 0);
        }

        return min($cap, $sum);
    }
}
