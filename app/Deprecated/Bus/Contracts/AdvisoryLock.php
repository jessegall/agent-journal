<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Access\Exceptions\StackLockTimedOut;
use Closure;

/**
 * A lock on a name, so the work of every holder of one name runs one at a time.
 *
 * @deprecated
 */
interface AdvisoryLock
{
    /**
     * Runs the work under the lock of the name.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws StackLockTimedOut
     */
    public function lock(string $name, Closure $work): mixed;

    /**
     * Runs the work under the lock of every name, taken in an order that never lets two holders wait on each other.
     *
     * @template TResult
     *
     * @param  list<string>  $names
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws StackLockTimedOut
     */
    public function lockAll(array $names, Closure $work): mixed;
}
