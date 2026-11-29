<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Answers\AnswerFrames;
use App\Bus\Answers\AnswerWork;
use App\Bus\Contracts\CommandFacts;
use App\Bus\Contracts\Events\FactStaging;
use App\Bus\Contracts\StatePushes;
use App\Bus\Contracts\Work\UnitOfWork;
use App\Bus\Exceptions\EventUnitRefused;
use App\Contracts\Events\Event;
use App\Support\ActiveEventUnits;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * What a transaction owner does with its event unit: open one, with its attempt's answer work, with the transaction,
 * run the queued child commands and drain its required work, refuse a failed unit before commit, mark the batch ready
 * after commit, erase it on rollback and detach it on every exit. A joining command drains its own work before it
 * returns.
 */
final readonly class EventUnitLifecycle implements CommandFacts, UnitOfWork
{
    public function __construct(
        private ActiveEventUnits $units,
        private TransactionListenerDrain $drain,
        private Publication $publication,
        private ConnectionInterface $database,
        private FactStaging $staging,
        private RunningCommand $running,
        private Container $container,
    ) {}

    /**
     * Runs one physical transaction's work in a fresh unit; $commit runs the physical commit after the checks.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @param  Closure(): void  $commit
     * @param  Closure(): void  $rollBack
     * @return TResult
     */
    public function run(
        ConnectionInterface $connection,
        string $owner,
        Closure $work,
        Closure $commit,
        Closure $rollBack,
    ): mixed {
        $unit = $this->units->open($connection);
        $answers = $this->units->workFor($connection)->get();

        try {
            $result = $work();
            $this->finish($unit, $answers);

            if ($unit->hasFailed()) {
                throw EventUnitRefused::failedBeforeCommit($owner);
            }

            $unit->seal();
            $commit();
            $unit->markReady();
            $this->units->close($connection);
            $this->publication->takeCommitted($unit);

            return $result;
        } catch (Throwable $failure) {
            if (! $unit->isReady()) {
                $rollBack();
                $unit->erase();
            }

            throw $failure;
        } finally {
            $this->units->close($connection);
        }
    }

    /**
     * Brings the attempt to quiet before seal: one item per turn, the next queued child command first, then the
     * required listeners of pending facts, then preparing the next push, then saving the next prepared stack, until
     * none is left. It does not run again inside itself, and refuses to
     * go on past a spent limit, a failed joined command or a failed unit.
     */
    public function finish(EventUnit $unit, AnswerWork $work): void
    {
        if ($work->isFinishing()) {
            return;
        }

        $work->beginFinish();

        try {
            do {
                $work->assertHealthy($unit, $this->running->failedJoinedCommand());

                if ($work->runNextCommand()) {
                    continue;
                }

                if ($unit->hasPending()) {
                    $this->drain->runTransactionListeners($unit);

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

            $work->assertHealthy($unit, $this->running->failedJoinedCommand());
        } finally {
            $work->endFinish();
        }
    }

    /**
     * Finishes the attempt of the unit open on the connection, from inside its owner's running scope, so each queued
     * child joins the owner's isolation and records its failure on the attempt.
     */
    public function finishOpen(ConnectionInterface $connection): void
    {
        $unit = $this->units->activeFor($connection);
        $work = $this->units->workFor($connection);

        if ($unit->isDefined() && $work->isDefined()) {
            $this->finish($unit->get(), $work->get());
        }
    }

    /**
     * Runs a command inside the transaction already open: its required work is drained before it returns, and a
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
            return $unit->runNested(function () use ($work, $unit): mixed {
                $result = $work();
                $this->drain->runTransactionListeners($unit);

                return $result;
            });
        } catch (Throwable $failure) {
            $unit->markFailed();

            throw $failure;
        }
    }

    public function runTransactionListeners(): void
    {
        $this->units->activeFor($this->database)->forAll(
            fn (EventUnit $unit) => $this->drain->runTransactionListeners($unit),
        );
    }

    /**
     * Sends a fact through the unit's ordered stream among the facts the models raise, released after the commit;
     * outside a unit its transaction listeners run and it goes out at once. A plain dispatch is received after the commit
     * too, but runs no transaction listener.
     */
    public function publishAfterCommit(Event $event): void
    {
        $active = $this->units->activeFor($this->database);

        if ($active->isEmpty()) {
            $this->drain->applyNow($event);
            $this->staging->deliver($event, null);

            return;
        }

        $active->get()->stage($event);
    }

    /**
     * Runs an operation whose facts wait until it ends: what its own saves raise is drained only when it returns,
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
        $answers = $this->container->make(AnswerFrames::class);
        $result = $unit->hold(fn (): mixed => $answers->driveScoped($work));
        $this->drain->runTransactionListeners($unit);

        return $result;
    }

    /**
     * The owner of the attempt's stack pushes, resolved when a push is prepared or saved: Stacks implements it.
     */
    private function pushes(): StatePushes
    {
        return $this->container->make(StatePushes::class);
    }
}
