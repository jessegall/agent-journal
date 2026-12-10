<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Time;

use App\Deprecated\Support\Time\Contracts\Sleeper as SleeperContract;

/**
 * @deprecated
 */
final readonly class Sleeper implements SleeperContract
{
    private const int NANOSECONDS_PER_MICROSECOND = 1_000;

    public function sleep(int $nanoseconds): void
    {
        usleep(intdiv($nanoseconds, self::NANOSECONDS_PER_MICROSECOND));
    }
}
