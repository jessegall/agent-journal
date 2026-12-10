<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\Search\Exceptions\StatementTimedOut;
use Closure;

/**
 * Runs storage statements under a deadline the database enforces, so a slow statement is cancelled.
 *
 * @deprecated
 */
interface StatementDeadlineRunner
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $statements
     * @return TResult
     *
     * @throws StatementTimedOut
     */
    public function within(int $milliseconds, Closure $statements): mixed;
}
