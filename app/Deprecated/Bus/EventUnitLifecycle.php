<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\CommandFactCollector;
use App\Deprecated\Bus\Contracts\StatePushOwner;
use App\Deprecated\Bus\Contracts\Work\UnitOfWork;
use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\Exceptions\EventUnitRefused;
use App\Deprecated\Bus\Results\ResultFrameFactory;
use App\Deprecated\Bus\Results\ResultWork;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use PhpOption\Option;
use Throwable;
use App\Deprecated\Bus\TransactionListenerRunner;
use App\Deprecated\Bus\Publication;
use App\Deprecated\Bus\CurrentTransaction;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Bus\EventUnit;

/**
 * What a transaction owner does with its event unit: open it with its attempt's answer work, run its queued children
 * and required work, refuse a failed unit before commit, mark the batch ready after commit, erase it on rollback and
 * detach it on every exit; a joining command runs the listeners of its own facts before it returns.
 *
 * @deprecated
 */
final readonly class EventUnitLifecycle implements CommandFactCollector, UnitOfWork
{
    public function __construct(
        private ActiveEventUnitRegistry $units,
        private TransactionListenerRunner $listenerRunner,
        private Publication $publication,
        private ConnectionInterface $database,
        private CurrentTransaction $currentTransaction,
        private Container $container,
        private Transaction $transaction,
    ) {}

    /**
     * Runs work in a transaction of its own with a fresh unit: the transaction commits once the unit is closed, and the
     * unit's facts are published after the commit.
     *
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
    ): mixed {
        return $this->runUnit(
            $connection,
            $owner,
            $work,
            fn (Closure $unitWork) => $this->transaction->runOn($connection, $unitWork, $options),
        );
    }

    /**
     * Runs work with a fresh unit in the transaction its outer owner opened and will commit.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function runInOpen(ConnectionInterface $connection, string $owner, Closure $work): mixed
    {
        return $this->runUnit($connection, $owner, $work, fn (Closure $unitWork) => $unitWork());
    }

    /**
     * Brings the attempt to quiet before closing, one item per turn: the next queued child, the required listeners of
     * pending facts, the next push, the next prepared stack. It never runs inside itself, and stops at a spent limit,
     * a failed joined command or a failed unit.
     */
    public function finish(EventUnit $unit, ResultWork $work): void
    {
        if ($work->isFinishing()) {
            return;
        }

        $work->finishing(fn () => $this->bringToQuiet($unit, $work));
    }

    /**
     * Finishes the attempt of the unit open on the connection, from inside its owner's running scope, so each queued
     * child joins the owner's isolation and records its failure on the attempt.
     */
    public function finishOpen(ConnectionInterface $connection): void
    {
        $unit = $this->units->activeFor($connection);
        $work = $this->units->workFor($connection);

        if ($this->hasUnitAndWork($unit, $work)) {
            $this->finish($unit->get(), $work->get());
        }
    }

    /**
     * Runs a command inside the transaction already open: the listeners its facts require run before it returns, and a
     * failure crossing it marks the unit failed. With no unit open the command runs as before.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(ConnectionInterface $connection, Closure $work): mixed
    {
        $active = $this->units->activeFor($connection);

        if ($active->isEmpty()) {
            return $work();
        }

        $unit = $active->get();

        try {
            return $unit->runNested(fn (): mixed => $this->runWithListeners($unit, $work));
        } catch (Throwable $failure) {
            $unit->markFailed();

            throw $failure;
        }
    }

    public function runTransactionListeners(): void
    {
        $this->units->activeFor($this->database)->forAll(
            fn (EventUnit $unit) => $this->listenerRunner->runTransactionListeners($unit),
        );
    }

    /**
     * Runs an operation whose facts wait until it ends: the listeners of what its own saves raise run only when it returns,
     * after the work it does on the way, and dropped when it throws. Outside a unit the work runs as before.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function holdUntilReturn(Closure $work): mixed
    {
        $active = $this->units->activeFor($this->database);

        if ($active->isEmpty()) {
            return $work();
        }

        $unit = $active->get();
        // Resolved here, not in the constructor: the frames' children run through the bus, whose middleware needs this.
        $results = $this->container->make(ResultFrameFactory::class);
        $result = $unit->hold(fn (): mixed => $results->driveScoped($work));
        $this->listenerRunner->runTransactionListeners($unit);

        return $result;
    }

    /**
     * The owner of the attempt's stack pushes, resolved when a push is prepared or saved: Stacks implements it.
     */
    private function pushes(): StatePushOwner
    {
        return $this->container->make(StatePushOwner::class);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @param  Closure(Closure(): TResult): TResult  $commit  runs the work and commits it
     * @return TResult
     */
    private function runUnit(ConnectionInterface $connection, string $owner, Closure $work, Closure $commit): mixed
    {
        [$result, $unit] = $this->units->within(
            $connection,
            fn (EventUnit $unit, ResultWork $results) => $this->runInTransaction($unit, $results, $work, $owner, $commit),
        );

        $this->publication->takeCommitted($unit);

        return $result;
    }

    /**
     * Runs the unit's work in the transaction, finishing the unit before it commits and erasing it when it fails.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @param  Closure(Closure(): TResult): TResult  $transaction
     * @return array{TResult, EventUnit}
     */
    private function runInTransaction(
        EventUnit $unit,
        ResultWork $results,
        Closure $work,
        string $owner,
        Closure $transaction,
    ): array {
        try {
            $result = $transaction(fn (): mixed => $this->finishWork($unit, $results, $work, $owner));
        } catch (Throwable $failure) {
            $unit->erase();

            throw $failure;
        }

        $unit->markReady();

        return [
            $result,
            $unit,
        ];
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function finishWork(EventUnit $unit, ResultWork $results, Closure $work, string $owner): mixed
    {
        $result = $work();
        $this->finish($unit, $results);

        if ($unit->hasFailed()) {
            throw EventUnitRefused::failedBeforeCommit($owner);
        }

        $unit->closeSlot();

        return $result;
    }

    /**
     * Takes one item per turn until none is left: a queued child, the listeners of pending facts, the next push.
     */
    private function bringToQuiet(EventUnit $unit, ResultWork $work): void
    {
        do {
            $this->currentTransaction->assertNoFailedJoinedCommand();
            $work->assertHealthy($unit);

            if ($work->runNextCommand()) {
                continue;
            }

            // The row saved last still holds its facts in the open slot until it is closed.
            $unit->closeSlot();

            if ($unit->hasPending()) {
                $this->listenerRunner->runTransactionListeners($unit);

                continue;
            }

            if ($work->prepareNextPush($this->pushes())) {
                continue;
            }

            if ($work->persistNextPreparedPush($this->pushes())) {
                continue;
            }

            break;
        } while (true);

        $this->currentTransaction->assertNoFailedJoinedCommand();
        $work->assertHealthy($unit);
    }

    /**
     * Runs the work, then the in-transaction listeners of the facts it raised.
     */
    private function runWithListeners(EventUnit $unit, Closure $work): mixed
    {
        $result = $work();
        $this->listenerRunner->runTransactionListeners($unit);

        return $result;
    }

    /**
     * @param  \PhpOption\Option<*>  $unit
     * @param  \PhpOption\Option<*>  $work
     */
    private function hasUnitAndWork(Option $unit, Option $work): bool
    {
        return $unit->isDefined() && $work->isDefined();
    }
}
