<?php

namespace App\Http\Controllers;

use App\Services\Gamification\GamificationService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaderboardController extends Controller
{
    private const TABS = ['points', 'streak_best', 'streak_current', 'month', 'week'];

    public function __invoke(Request $request, GamificationService $gamification): View
    {
        if (! config('site.show_leaderboard', false)) {
            abort(404);
        }

        $tab = $request->query('tab', 'points');
        if (! is_string($tab) || ! in_array($tab, self::TABS, true)) {
            $tab = 'points';
        }

        $fullNames = (bool) config('leaderboard.show_full_names', false);

        $rows = match ($tab) {
            'points' => $gamification->leaderboardPoints($fullNames),
            'streak_best' => $gamification->leaderboardStreakBest($fullNames),
            'streak_current' => $gamification->leaderboardStreakCurrent($fullNames),
            'month' => $gamification->leaderboardMonthlyVisits($fullNames),
            'week' => $gamification->leaderboardWeeklyVisits($fullNames),
        };

        $now = Carbon::now();
        $monthLabel = $now->format('m/Y');
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $now->copy()->endOfWeek(Carbon::SUNDAY);
        $weekLabel = $weekStart->format('d/m').' – '.$weekEnd->format('d/m/Y');

        $user = Auth::user();
        $highlightUserId = ($user !== null && $user->isStudent()) ? $user->id : null;

        $valueHeading = match ($tab) {
            'points' => 'Πόντοι',
            'streak_best' => 'Καλύτερο σερί (ημ.)',
            'streak_current' => 'Τρέχον σερί (ημ.)',
            'month' => 'Παρουσίες τον μήνα',
            'week' => 'Παρουσίες την εβδομάδα',
        };

        return view('leaderboard.index', [
            'page' => 'leaderboard',
            'title' => 'Κατάταξη — Under Pressure',
            'meta_description' => 'Κατατάξεις πόντων, σερί και παρουσιών στο Under Pressure.',
            'tab' => $tab,
            'rows' => $rows,
            'month_label' => $monthLabel,
            'week_label' => $weekLabel,
            'highlight_user_id' => $highlightUserId,
            'value_heading' => $valueHeading,
        ]);
    }
}
