<?php

namespace App\Services\Attendance;

final class CheckInResult
{
    public function __construct(
        public readonly string $status,
        public readonly int $streakCurrent = 0,
        public readonly int $streakBest = 0,
        public readonly int $pointsTotal = 0,
        public readonly int $pointsEarned = 0,
        public readonly int $coinsTotal = 0,
        public readonly int $coinsEarned = 0,
    ) {}

    public static function success(
        int $streakCurrent,
        int $streakBest,
        int $pointsTotal,
        int $pointsEarned,
        int $coinsTotal = 0,
        int $coinsEarned = 0,
    ): self {
        return new self('success', $streakCurrent, $streakBest, $pointsTotal, $pointsEarned, $coinsTotal, $coinsEarned);
    }

    public static function alreadyToday(int $streakCurrent, int $streakBest, int $pointsTotal, int $coinsTotal = 0): self
    {
        return new self('already_today', $streakCurrent, $streakBest, $pointsTotal, 0, $coinsTotal, 0);
    }

    public static function invalidToken(): self
    {
        return new self('invalid_token');
    }

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }

    public function isAlreadyToday(): bool
    {
        return $this->status === 'already_today';
    }

    public function isInvalidToken(): bool
    {
        return $this->status === 'invalid_token';
    }
}
