<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts\Work;

use App\Deprecated\Bus\Dtos\TransactionSetup;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * One transaction together with the events its rows raise: run() gives work a unit and a transaction of its own,
 * the unit's facts published after the commit, and within() runs work inside the unit already open.
 *
 * @deprecated
 */
interface UnitOfWork
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function run(
        ConnectionInterface $connection,
        string $owner,
        Closure $work,
        TransactionSetup $options,
    ): mixed;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(ConnectionInterface $connection, Closure $work): mixed;
}
