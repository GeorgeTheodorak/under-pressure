<?php

return [

    'limit' => (int) env('LEADERBOARD_LIMIT', 50),

    /** Public leaderboard: show full names (true) or masked names (false). */
    'show_full_names' => env('LEADERBOARD_FULL_NAMES', false),

    /**
     * Point tiers (highest matching min applies) — labels for UI.
     *
     * @var list<array{min: int, label: string}>
     */
    'tiers' => [
        ['min' => 0, 'label' => 'Νέος μαχητής'],
        ['min' => 150, 'label' => 'Σταθερός'],
        ['min' => 400, 'label' => 'Δυνατός'],
        ['min' => 1000, 'label' => 'Κορυφαίος'],
        ['min' => 2500, 'label' => 'Θρύλος του χώρου'],
    ],

    /**
     * Simple badges (unlocked when condition met). Shown on profile & leaderboards context.
     *
     * @var list<array{id: string, label: string, description: string, min_points?: int, min_streak_best?: int, min_check_ins?: int}>
     */
    'badges' => [
        [
            'id' => 'first_step',
            'label' => 'Πρώτο βήμα',
            'description' => 'Πρώτη καταχωρημένη παρουσία.',
            'min_check_ins' => 1,
        ],
        [
            'id' => 'week_fire',
            'label' => 'Εβδομάδα φωτιά',
            'description' => 'Σερί 7 ημερών (καλύτερο).',
            'min_streak_best' => 7,
        ],
        [
            'id' => 'month_warrior',
            'label' => 'Μήνας πολεμιστή',
            'description' => 'Σερί 30 ημερών (καλύτερο).',
            'min_streak_best' => 30,
        ],
        [
            'id' => 'points_500',
            'label' => '500 πόντοι',
            'description' => 'Συνολικοί πόντοι ≥ 500.',
            'min_points' => 500,
        ],
        [
            'id' => 'points_2000',
            'label' => '2000 πόντοι',
            'description' => 'Συνολικοί πόντοι ≥ 2000.',
            'min_points' => 2000,
        ],
    ],
];
