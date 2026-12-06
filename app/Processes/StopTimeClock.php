<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Contracts\StopTime as StopTimeContract;
use App\Processes\Contracts\StopTimeClock as StopTimesContract;
use App\Support\Time\Contracts\MonotonicClock;

final readonly class StopTimeClock implements StopTimesContract
{
    public function __construct(private MonotonicClock $clock) {}

    public function at(int $nanoseconds): StopTimeContract
    {
        return new StopTime($this->clock, $nanoseconds);
    }
}
