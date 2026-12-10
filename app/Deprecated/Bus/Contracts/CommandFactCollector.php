<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use Closure;

/**
 * What a command's own code asks of the facts its transaction collects: run the required work now, and hold an
 * operation's facts until it returns.
 *
 * @deprecated
 */
interface CommandFactCollector
{
    /**
     * Runs the transaction listeners of every fact collected so far, before the code goes on to read what they wrote.
     */
    public function runTransactionListeners(): void;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function holdUntilReturn(Closure $work): mixed;
}
