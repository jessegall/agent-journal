<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Time;

use App\Deprecated\Support\Time\Contracts\MonotonicClock as MonotonicClockContract;

/**
 * The system's high-resolution monotonic clock.
 *
 * @deprecated
 */
final readonly class MonotonicClock implements MonotonicClockContract
{
    public function nanoseconds(): int
    {
        return hrtime(true);
    }
}
