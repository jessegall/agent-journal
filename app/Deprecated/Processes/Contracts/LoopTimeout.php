<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Contracts;

use Closure;

/**
 * Ends the process when a pass runs past its time, even inside a blocking call.
 *
 * @deprecated
 */
interface LoopTimeout
{
    /**
     * Runs the work, ending the process when it runs past the seconds; the timeout is called off when it ends.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(int $seconds, Closure $work): mixed;
}
