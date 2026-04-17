<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Gamification\GamificationService;
use App\Support\CharacterAppearance;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(GamificationService $gamification): View
    {
        $user = Auth::user();
        $checkIns = $user->attendanceCheckIns()
            ->with('qrToken')
            ->limit(30)
            ->get();

        return view('student.dashboard', [
            'page' => 'student-dashboard',
            'title' => 'Ο λογαριασμός μου — Under Pressure',
            'meta_description' => 'Παρουσίες, σερί και πόντοι στο Under Pressure.',
            'user' => $user,
            'character_config_json' => CharacterAppearance::configJson(
                is_array($user->character_config) ? $user->character_config : null
            ),
            'character_presets_json' => CharacterAppearance::presetsJson(),
            'check_ins' => $checkIns,
            'ranks' => $gamification->ranksForUser($user),
            'tier_label' => $gamification->tierLabelForUser($user),
            'badges' => $gamification->badgesForUser($user),
            'badges_unlocked' => $gamification->unlockedBadgeCount($user),
            'flash_ok' => session()->pull('flash_ok'),
            'flash_info' => session()->pull('flash_info'),
            'flash_error' => session()->pull('flash_error'),
        ]);
    }
}
