<?php

namespace App\Services\Attendance;

use App\Models\AttendanceCheckIn;
use App\Models\AttendanceQrToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function recordCheckIn(User $user, AttendanceQrToken $qrToken): CheckInResult
    {
        if (! $qrToken->is_active) {
            return CheckInResult::invalidToken();
        }

        $tz = config('app.timezone');
        $today = Carbon::now($tz)->startOfDay();

        return DB::transaction(function () use ($user, $qrToken, $today): CheckInResult {
            /** @var User $locked */
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $already = AttendanceCheckIn::query()
                ->where('user_id', $locked->getKey())
                ->whereDate('check_in_date', $today)
                ->exists();

            if ($already) {
                return CheckInResult::alreadyToday(
                    $locked->attendance_streak_current,
                    $locked->attendance_streak_best,
                    $locked->attendance_points,
                    (int) $locked->wallet_coins,
                );
            }

            $lastDate = $locked->attendance_last_check_in_date;
            $yesterday = $today->copy()->subDay();

            if ($lastDate === null) {
                $newStreak = 1;
            } else {
                $last = Carbon::parse($lastDate)->setTimezone($tz)->startOfDay();
                if ($last->equalTo($yesterday)) {
                    $newStreak = $locked->attendance_streak_current + 1;
                } else {
                    $newStreak = 1;
                }
            }

            $best = max((int) $locked->attendance_streak_best, $newStreak);
            $basePoints = (int) config('attendance.points_per_check_in', 10);
            $streakBonus = min($newStreak * (int) config('attendance.streak_bonus_per_day', 1), (int) config('attendance.streak_bonus_cap', 50));
            $pointsEarned = $basePoints + $streakBonus;
            $newPoints = (int) $locked->attendance_points + $pointsEarned;

            $baseCoins = (int) config('economy.coins_per_check_in', 12);
            $coinStreakBonus = min(
                $newStreak * (int) config('economy.coins_streak_multiplier', 1),
                (int) config('economy.coins_streak_bonus_cap', 40)
            );
            $coinsEarned = $baseCoins + $coinStreakBonus;
            $newCoins = (int) $locked->wallet_coins + $coinsEarned;

            AttendanceCheckIn::query()->create([
                'user_id' => $locked->getKey(),
                'attendance_qr_token_id' => $qrToken->getKey(),
                'check_in_date' => $today->toDateString(),
                'checked_in_at' => now(),
            ]);

            $locked->forceFill([
                'attendance_streak_current' => $newStreak,
                'attendance_streak_best' => $best,
                'attendance_last_check_in_date' => $today->toDateString(),
                'attendance_points' => $newPoints,
                'wallet_coins' => $newCoins,
            ])->save();

            return CheckInResult::success($newStreak, $best, $newPoints, $pointsEarned, $newCoins, $coinsEarned);
        });
    }
}
