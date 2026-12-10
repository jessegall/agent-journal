<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine;

use App\Deprecated\Processes\Contracts\LoopTimeout as LoopTimeoutContract;
use Closure;

/**
 * The process alarm: SIGALRM keeps its default disposition, which terminates the process, because a PHP handler may
 * never run inside a blocking call. No handler for SIGALRM may be installed anywhere in the engine.
 *
 * @deprecated
 */
final readonly class LoopTimeout implements LoopTimeoutContract
{
    public function within(int $seconds, Closure $work): mixed
    {
        pcntl_alarm($seconds);

        try {
            return $work();
        } finally {
            pcntl_alarm(0);
        }
    }
}
