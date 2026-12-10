<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Support\Time\Contracts\Sleeper;
use Closure;

/**
 * A sleeper that stops a loop the first time the loop rests, instead of waiting.
 */
final class StoppingSleeper implements Sleeper
{
    private bool $hasStopped = false;

    /**
     * @param  Closure(): void  $stop
     */
    public function __construct(private readonly Closure $stop) {}

    public function sleep(int $nanoseconds): void
    {
        if ($this->hasStopped) {
            return;
        }

        $this->hasStopped = true;
        ($this->stop)();
    }
}
