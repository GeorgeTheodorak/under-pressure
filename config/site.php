<?php

return [
    /** Προσωρινά κρυφό τμήμα «Ιστορία» στη σελίδα Krav Maga — `SITE_SHOW_KRAV_HISTORY=true` στο .env για επανενεργοποίηση. */
    'show_krav_history' => filter_var(env('SITE_SHOW_KRAV_HISTORY', false), FILTER_VALIDATE_BOOLEAN),

    /** Δημόσια κατάταξη (/leaderboard) και συνδέσεις στο μενού — `SITE_SHOW_LEADERBOARD=true` για επανενεργοποίηση. */
    'show_leaderboard' => filter_var(env('SITE_SHOW_LEADERBOARD', false), FILTER_VALIDATE_BOOLEAN),

    'contact_email' => env('SITE_CONTACT_EMAIL', 'info@under-pressure.gr'),
    'phone_display' => env('SITE_PHONE_DISPLAY', '+30 698 573 3072'),
    'phone_tel' => env('SITE_PHONE_TEL', '+306985733072'),
];
