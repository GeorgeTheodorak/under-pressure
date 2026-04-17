<?php

return [

    'student_registration_enabled' => env('STUDENT_REGISTRATION_ENABLED', true),

    'points_per_check_in' => 10,

    'streak_bonus_per_day' => 1,

    'streak_bonus_cap' => 50,

    /*
    | Geofence for QR check-in (WGS84). Set in .env — required for check-in to work.
    | Example (Athens area): GYM_LATITUDE=37.984 GYM_LONGITUDE=23.728
    */
    'gym_latitude' => env('GYM_LATITUDE'),

    'gym_longitude' => env('GYM_LONGITUDE'),

    /** Max distance from gym center in meters (default ~150 m). */
    'gym_radius_meters' => (int) env('GYM_RADIUS_METERS', 150),

];
