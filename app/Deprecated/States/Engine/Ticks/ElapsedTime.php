<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Ticks;

use App\Deprecated\States\Engine\Exceptions\MonotonicClockWentBack;

/**
 * How much time passed, held in whole nanoseconds; approximate when it was not measured on one monotonic clock.
 *
 * @deprecated
 */
final readonly class ElapsedTime
{
    private const int NANOSECONDS_PER_SECOND = 1_000_000_000;

    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    private function __construct(
        public int $nanoseconds,
        public bool $isApproximate,
    ) {}

    /**
     * The exact time between two readings of one monotonic clock.
     *
     * @throws MonotonicClockWentBack
     */
    public static function between(int $startNanoseconds, int $endNanoseconds): self
    {
        if (self::endsBeforeStart($endNanoseconds, $startNanoseconds)) {
            throw MonotonicClockWentBack::between($startNanoseconds, $endNanoseconds);
        }

        return new self($endNanoseconds - $startNanoseconds, false);
    }

    public static function fromSeconds(float $seconds, bool $isApproximate): self
    {
        return new self((int) round($seconds * self::NANOSECONDS_PER_SECOND), $isApproximate);
    }

    public static function zero(bool $isApproximate): self
    {
        return new self(0, $isApproximate);
    }

    public function seconds(): float
    {
        return $this->nanoseconds / self::NANOSECONDS_PER_SECOND;
    }

    public function milliseconds(): int
    {
        return intdiv($this->nanoseconds, self::NANOSECONDS_PER_MILLISECOND);
    }

    public function isApproximate(): bool
    {
        return $this->isApproximate;
    }

    /**
     * Both spans together; approximate when either is.
     */
    public function plus(self $other): self
    {
        return new self($this->nanoseconds + $other->nanoseconds, $this->isApproximate || $other->isApproximate);
    }

    private static function endsBeforeStart(int $endNanoseconds, int $startNanoseconds): bool
    {
        return $endNanoseconds < $startNanoseconds;
    }
}
