<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Support\Time\Contracts\Sleeper;
use Tests\Deprecated\Support\FakeMonotonicClock;

/**
 * Sleeps by moving the fake monotonic clock, with an optional stall added to the first sleep.
 */
final class FakeSleeper implements Sleeper
{
    public function __construct(
        private readonly FakeMonotonicClock $clock,
        private int $firstStallNanoseconds = 0,
    ) {}

    public function sleep(int $nanoseconds): void
    {
        $this->clock->advance($nanoseconds + $this->firstStallNanoseconds);
        $this->firstStallNanoseconds = 0;
    }
}
