<?php

namespace App\Services\Gamification;

use App\Models\AttendanceCheckIn;
use App\Models\User;
use App\Support\LeaderboardDisplayName;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    /**
     * @return Collection<int, object{rank: int, user_id: int, display_name: string, value: int}>
     */
    public function leaderboardPoints(bool $fullNames, ?int $limit = null): Collection
    {
        $limit = $limit ?? (int) config('leaderboard.limit', 50);

        $rows = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->orderByDesc('attendance_points')
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'attendance_points']);

        return $this->withDenseRanks($rows, 'attendance_points', $fullNames);
    }

    /**
     * @return Collection<int, object{rank: int, user_id: int, display_name: string, value: int}>
     */
    public function leaderboardStreakBest(bool $fullNames, ?int $limit = null): Collection
    {
        $limit = $limit ?? (int) config('leaderboard.limit', 50);

        $rows = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->orderByDesc('attendance_streak_best')
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'attendance_streak_best']);

        return $this->withDenseRanks($rows, 'attendance_streak_best', $fullNames);
    }

    /**
     * @return Collection<int, object{rank: int, user_id: int, display_name: string, value: int}>
     */
    public function leaderboardStreakCurrent(bool $fullNames, ?int $limit = null): Collection
    {
        $limit = $limit ?? (int) config('leaderboard.limit', 50);

        $rows = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->orderByDesc('attendance_streak_current')
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'attendance_streak_current']);

        return $this->withDenseRanks($rows, 'attendance_streak_current', $fullNames);
    }

    /**
     * @return Collection<int, object{rank: int, user_id: int, display_name: string, value: int}>
     */
    public function leaderboardMonthlyVisits(bool $fullNames, ?Carbon $month = null, ?int $limit = null): Collection
    {
        $limit = $limit ?? (int) config('leaderboard.limit', 50);
        $month = $month ?? Carbon::now();
        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        $aggregates = DB::table('attendance_check_ins')
            ->join('users', 'users.id', '=', 'attendance_check_ins.user_id')
            ->where('users.role', User::ROLE_STUDENT)
            ->whereBetween('attendance_check_ins.check_in_date', [$start, $end])
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.id as user_id, users.name, COUNT(*) as visit_count')
            ->orderByDesc('visit_count')
            ->orderBy('users.name')
            ->limit($limit)
            ->get();

        $collection = $aggregates->map(fn ($r) => (object) [
            'id' => (int) $r->user_id,
            'name' => $r->name,
            'value' => (int) $r->visit_count,
        ]);

        return $this->withDenseRanksFromPairs($collection, $fullNames);
    }

    /**
     * @return Collection<int, object{rank: int, user_id: int, display_name: string, value: int}>
     */
    public function leaderboardWeeklyVisits(bool $fullNames, ?Carbon $week = null, ?int $limit = null): Collection
    {
        $limit = $limit ?? (int) config('leaderboard.limit', 50);
        $ref = $week ?? Carbon::now();
        $start = $ref->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $end = $ref->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();

        $aggregates = DB::table('attendance_check_ins')
            ->join('users', 'users.id', '=', 'attendance_check_ins.user_id')
            ->where('users.role', User::ROLE_STUDENT)
            ->whereBetween('attendance_check_ins.check_in_date', [$start, $end])
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.id as user_id, users.name, COUNT(*) as visit_count')
            ->orderByDesc('visit_count')
            ->orderBy('users.name')
            ->limit($limit)
            ->get();

        $collection = $aggregates->map(fn ($r) => (object) [
            'id' => (int) $r->user_id,
            'name' => $r->name,
            'value' => (int) $r->visit_count,
        ]);

        return $this->withDenseRanksFromPairs($collection, $fullNames);
    }

    /**
     * @return array{points: int, streak_best: int, streak_current: int, month_visits: int, week_visits: int}
     */
    public function ranksForUser(User $user): array
    {
        if (! $user->isStudent()) {
            return [
                'points' => 0,
                'streak_best' => 0,
                'streak_current' => 0,
                'month_visits' => 0,
                'week_visits' => 0,
            ];
        }

        return [
            'points' => $this->denseRankPoints($user),
            'streak_best' => $this->denseRankColumn($user, 'attendance_streak_best'),
            'streak_current' => $this->denseRankColumn($user, 'attendance_streak_current'),
            'month_visits' => $this->competitionRankMonthlyVisits($user),
            'week_visits' => $this->competitionRankWeeklyVisits($user),
        ];
    }

    public function tierLabelForUser(User $user): string
    {
        $points = (int) $user->attendance_points;
        $tiers = config('leaderboard.tiers', []);
        $label = 'Νέος μαχητής';
        foreach ($tiers as $tier) {
            if ($points >= (int) $tier['min']) {
                $label = $tier['label'];
            }
        }

        return $label;
    }

    /**
     * @return list<array{id: string, label: string, description: string, unlocked: bool}>
     */
    public function badgesForUser(User $user): array
    {
        if (! $user->isStudent()) {
            return [];
        }

        $checkIns = AttendanceCheckIn::query()->where('user_id', $user->id)->count();
        $badges = config('leaderboard.badges', []);
        $out = [];

        foreach ($badges as $b) {
            $unlocked = true;
            if (isset($b['min_points']) && $user->attendance_points < (int) $b['min_points']) {
                $unlocked = false;
            }
            if (isset($b['min_streak_best']) && $user->attendance_streak_best < (int) $b['min_streak_best']) {
                $unlocked = false;
            }
            if (isset($b['min_check_ins']) && $checkIns < (int) $b['min_check_ins']) {
                $unlocked = false;
            }

            $out[] = [
                'id' => $b['id'],
                'label' => $b['label'],
                'description' => $b['description'],
                'unlocked' => $unlocked,
            ];
        }

        return $out;
    }

    public function unlockedBadgeCount(User $user): int
    {
        return collect($this->badgesForUser($user))->where('unlocked', true)->count();
    }

    private function denseRankPoints(User $user): int
    {
        $v = (int) $user->attendance_points;

        return 1 + (int) DB::table('users')
            ->where('role', User::ROLE_STUDENT)
            ->where('attendance_points', '>', $v)
            ->distinct()
            ->count('attendance_points');
    }

    private function denseRankColumn(User $user, string $column): int
    {
        $v = (int) $user->getAttribute($column);

        return 1 + (int) DB::table('users')
            ->where('role', User::ROLE_STUDENT)
            ->where($column, '>', $v)
            ->distinct()
            ->count($column);
    }

    /** Competition rank: 1 + number of students with strictly more visits this calendar month. */
    private function competitionRankMonthlyVisits(User $user): int
    {
        $month = Carbon::now();
        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        $myCount = (int) AttendanceCheckIn::query()
            ->where('user_id', $user->id)
            ->whereBetween('check_in_date', [$start, $end])
            ->count();

        $row = DB::selectOne(
            'SELECT COUNT(*) AS n FROM (
                SELECT ac.user_id
                FROM attendance_check_ins ac
                INNER JOIN users u ON u.id = ac.user_id AND u.role = ?
                WHERE ac.check_in_date BETWEEN ? AND ?
                GROUP BY ac.user_id
                HAVING COUNT(*) > ?
            ) t',
            [User::ROLE_STUDENT, $start, $end, $myCount]
        );

        return 1 + (int) ($row->n ?? 0);
    }

    /** Competition rank for ISO week (Mon–Sun), app timezone. */
    private function competitionRankWeeklyVisits(User $user): int
    {
        $ref = Carbon::now();
        $start = $ref->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $end = $ref->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();

        $myCount = (int) AttendanceCheckIn::query()
            ->where('user_id', $user->id)
            ->whereBetween('check_in_date', [$start, $end])
            ->count();

        $row = DB::selectOne(
            'SELECT COUNT(*) AS n FROM (
                SELECT ac.user_id
                FROM attendance_check_ins ac
                INNER JOIN users u ON u.id = ac.user_id AND u.role = ?
                WHERE ac.check_in_date BETWEEN ? AND ?
                GROUP BY ac.user_id
                HAVING COUNT(*) > ?
            ) t',
            [User::ROLE_STUDENT, $start, $end, $myCount]
        );

        return 1 + (int) ($row->n ?? 0);
    }

    /**
     * @param  Collection<int, User>  $rows
     * @return Collection<int, object{rank: int, user_id: int, display_name: string, value: int}>
     */
    private function withDenseRanks(Collection $rows, string $valueKey, bool $fullNames): Collection
    {
        $out = collect();
        $rank = 1;
        $prev = null;

        foreach ($rows->values() as $i => $user) {
            /** @var User $user */
            $val = (int) $user->getAttribute($valueKey);
            if ($i > 0 && $val < (int) $prev) {
                $rank = $i + 1;
            }
            $prev = $val;

            $out->push((object) [
                'rank' => $rank,
                'user_id' => (int) $user->id,
                'display_name' => LeaderboardDisplayName::forUser($user, $fullNames),
                'value' => $val,
            ]);
        }

        return $out;
    }

    /**
     * @param  Collection<int, object{id: int, name: string, value: int}>  $pairs
     * @return Collection<int, object{rank: int, user_id: int, display_name: string, value: int}>
     */
    private function withDenseRanksFromPairs(Collection $pairs, bool $fullNames): Collection
    {
        $out = collect();
        $rank = 1;
        $prev = null;

        foreach ($pairs->values() as $i => $row) {
            $val = (int) $row->value;
            if ($i > 0 && $val < (int) $prev) {
                $rank = $i + 1;
            }
            $prev = $val;

            $u = new User;
            $u->id = $row->id;
            $u->name = $row->name;
            $u->role = User::ROLE_STUDENT;

            $out->push((object) [
                'rank' => $rank,
                'user_id' => (int) $row->id,
                'display_name' => LeaderboardDisplayName::forUser($u, $fullNames),
                'value' => $val,
            ]);
        }

        return $out;
    }
}
