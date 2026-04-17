<?php

return [

    /**
     * Μία «μονάδα παρουσίας» για τη σκάλα επιπέδων → τόσα XP (null = attendance.points_per_check_in).
     */
    'visit_xp_unit' => null,

    /**
     * Παρουσίες που προστίθενται σωρευτικά για L2, L3, L4, L5 (μετά level_visit_increment_default).
     * Παράδειγμα με unit=10 XP: L2 στα 10, L3 στα 30, L4 στα 70, L5 στα 120 συνολικά XP.
     */
    'level_visit_increments' => [1, 2, 4, 5],

    /** Από L6 και πάνω: κάθε επίπεδο +τόσες παρουσίες στο σωρευτικό σύνολο. */
    'level_visit_increment_default' => 5,

    'max_level' => 99,

    /**
     * Preset keys → hex. Only these may be saved (validated server-side).
     */
    'skin' => [
        'porcelain' => '#fde4dc',
        'peach' => '#f5c4a8',
        'tan' => '#d4a574',
        'brown' => '#8d5524',
        'deep' => '#5c3d2e',
    ],

    'hair_color' => [
        'black' => '#1a1510',
        'brown' => '#5c3d2e',
        'blonde' => '#e8c547',
        'red' => '#c74b36',
        'silver' => '#b8bdc4',
        'blue' => '#3d6fb8',
    ],

    'shirt' => [
        'ember' => '#e6392e',
        'coal' => '#2a2d34',
        'ice' => '#e8ecf2',
        'forest' => '#2d6a4f',
        'gold' => '#c9a227',
        'violet' => '#6c5ce7',
    ],

    /** Open Peeps head index 0–7 (κοντά → αφρόκομμα). */
    'hair_styles' => 8,
];
