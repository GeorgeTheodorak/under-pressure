<?php

return [

    /** Νομίσματα γυμναστηρίου ανά επιτυχή παρουσία QR (βάση). */
    'coins_per_check_in' => (int) env('COINS_PER_CHECK_IN', 12),

    /** Επιπλέον νομίσματα από σερί (όπως το streak bonus XP, ίδιο cap). */
    'coins_streak_multiplier' => 1,

    'coins_streak_bonus_cap' => (int) env('COINS_STREAK_CAP', 40),
];
