<?php

/**
 * Μάχη dungeon: στατιστικά + μπουνιά/κλωτσιά, 50% πιθανότητα χτυπήματος, dodge από ευελιξία.
 */
return [

    /** Πιθανότητα να «κάτσει» ένα χτύπημα (παίκτης ή εχθρός), 0–1. */
    'hit_chance' => (float) env('COMBAT_HIT_CHANCE', 0.5),

    /** Ζωή παίκτη: βάση + αντοχή × συντελεστής. */
    'hp_base' => (int) env('COMBAT_HP_BASE', 20),
    'hp_per_stamina' => (int) env('COMBAT_HP_PER_STAMINA', 6),

    /** Ζημιά παίκτη: βάση + δύναμη × πολλαπλασιαστής ανά κίνηση + μικρό μπόνους από εξοπλισμό (επίπεδο μάχης gear). */
    'player_damage_base' => (int) env('COMBAT_PLAYER_DMG_BASE', 1),
    'player_punch_mult' => (float) env('COMBAT_PLAYER_PUNCH_MULT', 2.0),
    'player_kick_mult' => (float) env('COMBAT_PLAYER_KICK_MULT', 3.0),
    'gear_flat_damage_per_bonus' => (float) env('COMBAT_GEAR_DMG_PER_BONUS', 0.35),

    /** Εχθρός: ζωή και ζημιά από επίπεδο εχθρού. */
    'enemy_hp_base' => (int) env('COMBAT_ENEMY_HP_BASE', 16),
    'enemy_hp_per_level' => (int) env('COMBAT_ENEMY_HP_PER_LEVEL', 4),
    'enemy_damage_base' => (int) env('COMBAT_ENEMY_DMG_BASE', 2),
    'enemy_damage_per_level' => (float) env('COMBAT_ENEMY_DMG_PER_LEVEL', 1.25),
    'enemy_punch_mult' => (float) env('COMBAT_ENEMY_PUNCH_MULT', 1.6),
    'enemy_kick_mult' => (float) env('COMBAT_ENEMY_KICK_MULT', 2.4),

    /**
     * Dodge όταν ο εχθρός χτυπά: πιθανότητα = min(max, ευελιξία × ανά μονάδα).
     * Αν dodge, η ζημιά του εχθρού γίνεται 0.
     */
    'dodge_per_agility' => (float) env('COMBAT_DODGE_PER_AGILITY', 0.02),
    'dodge_max' => (float) env('COMBAT_DODGE_MAX', 0.38),
];
