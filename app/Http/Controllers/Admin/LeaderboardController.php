<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Gamification\GamificationService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    private const TABS = ['points', 'streak_best', 'streak_current', 'month', 'week'];

    public function __invoke(Request $request, GamificationService $gamification): View
    {
        $tab = $request->query('tab', 'points');
        if (! is_string($tab) || ! in_array($tab, self::TABS, true)) {
            $tab = 'points';
        }

        $rows = match ($tab) {
            'points' => $gamification->leaderboardPoints(true),
            'streak_best' => $gamification->leaderboardStreakBest(true),
            'streak_current' => $gamification->leaderboardStreakCurrent(true),
            'month' => $gamification->leaderboardMonthlyVisits(true),
            'week' => $gamification->leaderboardWeeklyVisits(true),
        };

        $now = Carbon::now();
        $monthLabel = $now->format('m/Y');
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $now->copy()->endOfWeek(Carbon::SUNDAY);
        $weekLabel = $weekStart->format('d/m').' – '.$weekEnd->format('d/m/Y');

        $valueHeading = match ($tab) {
            'points' => 'Πόντοι',
            'streak_best' => 'Καλύτερο σερί (ημ.)',
            'streak_current' => 'Τρέχον σερί (ημ.)',
            'month' => 'Παρουσίες τον μήνα',
            'week' => 'Παρουσίες την εβδομάδα',
        };

        $emailById = User::query()
            ->whereIn('id', $rows->pluck('user_id'))
            ->pluck('email', 'id');

        $rows = $rows->map(function ($r) use ($emailById) {
            return (object) [
                'rank' => $r->rank,
                'user_id' => $r->user_id,
                'display_name' => $r->display_name,
                'value' => $r->value,
                'email' => $emailById[$r->user_id] ?? '',
            ];
        });

        return view('admin.leaderboard.index', [
            'tab' => $tab,
            'rows' => $rows,
            'month_label' => $monthLabel,
            'week_label' => $weekLabel,
            'value_heading' => $valueHeading,
        ]);
    }
}
