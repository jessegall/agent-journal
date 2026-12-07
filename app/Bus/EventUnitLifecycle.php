<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommandFactCollector;
use App\Bus\Contracts\OuterTransactionOwner;
use App\Bus\Contracts\StatePushOwner;
use App\Bus\Contracts\Work\UnitOfWork;
use App\Bus\Dtos\TransactionSetup;
use App\Bus\Effects\CurrentEffectStack;
use App\Bus\Effects\EffectStack;
use App\Bus\Effects\Exceptions\EffectRefused;
use App\Bus\Effects\Exceptions\RolledBackConflict;
use App\Bus\Effects\Exceptions\TransactionOutcomeFailed;
use App\Bus\Effects\SettleEffect;
use App\Bus\Enums\EffectOutcome;
use App\Bus\Exceptions\EventUnitRefused;
use App\Bus\Results\ResultFrameFactory;
use App\Bus\Results\ResultWork;
use App\Support\ActiveEventUnitRegistry;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * What a transaction owner does with its event unit: open it with its attempt's answer work, run its queued children
 * and required work, refuse a failed unit before commit, mark the batch ready after commit, erase it on rollback and
 * detach it on every exit; a joining command runs the listeners of its own facts before it returns.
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
        private CurrentPhysicalAttempt $physical,
        private CurrentEffectStack $effects,
        private SettleEffect $settlement,
        private OuterTransactionOwner $outerOwner,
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
        $attempt = new PhysicalAttempt($connection, $this->transaction);

        return $this->physical->within($attempt, fn () => $this->runUnit($connection, $owner, $work, $attempt, $options));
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
        return $this->runUnit($connection, $owner, $work);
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
     * @return TResult
     */
    private function runUnit(
        ConnectionInterface $connection,
        string $owner,
        Closure $work,
        PhysicalAttempt|null $attempt = null,
        TransactionSetup|null $options = null,
    ): mixed {
        $stack = new EffectStack();
        $logical = $attempt === null ? $this->outerOwner->effectOutcome() : null;

        try {
            [$result, $unit] = $this->units->within(
                $connection,
                fn (EventUnit $unit, ResultWork $results) => $this->runInTransaction(
                    $unit,
                    $results,
                    $work,
                    $owner,
                    $attempt,
                    $options,
                    $logical,
                ),
                $stack,
            );
        } catch (Throwable $failure) {
            $this->settleFailure($stack, $attempt, $logical, $failure);
        }

        $outcome = $logical ?? EffectOutcome::Committed;
        $this->settlement->run($stack, $outcome);

        if ($outcome !== EffectOutcome::Committed) {
            $unit->erase();
            $failure = EffectRefused::for($owner, 'the logical handoff did not commit');

            throw new TransactionOutcomeFailed($outcome, $failure);
        }

        $this->publication->takeCommitted($unit);

        return $result;
    }

    private function settleFailure(
        EffectStack $stack,
        PhysicalAttempt|null $attempt,
        EffectOutcome|null $logical,
        Throwable $failure,
    ): never {
        $outcome = $attempt?->outcomeAfterFailure($failure) ?? $logical ?? EffectOutcome::Unknown;
        $root = $attempt?->rootFailure($failure) ?? $failure;
        $safe = $this->settlement->run($stack, $outcome);

        if ($this->hasDifferentRootFailure($root, $failure)) {
            $this->settlement->notify($failure);
        }

        if ($this->canRetryConflict($safe, $outcome, $root)) {
            throw new RolledBackConflict($root);
        }

        if ($this->hasUncertainOuterOutcome($attempt, $outcome)) {
            throw new TransactionOutcomeFailed($outcome, $root);
        }

        throw $root;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return array{TResult, EventUnit}
     */
    private function runInTransaction(
        EventUnit $unit,
        ResultWork $results,
        Closure $work,
        string $owner,
        PhysicalAttempt|null $attempt = null,
        TransactionSetup|null $options = null,
        EffectOutcome|null $logical = null,
    ): array {
        try {
            if ($this->hasNoAttemptOptions($options, $attempt)) {
                $result = $this->runWork($unit, $results, $work, $owner, null, $logical);
            } else {
                $connection = $attempt->connection;

                $result = $this->transaction->runOn(
                    $connection,
                    fn () => $this->runWork($unit, $results, $work, $owner, $attempt),
                    $options,
                );
            }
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
    private function runWork(
        EventUnit $unit,
        ResultWork $results,
        Closure $work,
        string $owner,
        PhysicalAttempt|null $attempt = null,
        EffectOutcome|null $logical = null,
    ): mixed {
        try {
            $attempt?->open();

            $result = $this->effects->within(
                $results->effects,
                fn (string $step) => $this->admitEffect($step, $results, $attempt, $logical),
                fn () => $this->finishWork($unit, $results, $work, $owner),
            );

            $results->effects->seal();
            $attempt?->markCommitting();

            return $result;
        } catch (Throwable $failure) {
            $attempt?->recordWorkFailure($failure);

            throw $failure;
        }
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
        $results->effects->assertHealthy();

        return $result;
    }

    private function admitEffect(
        string $step,
        ResultWork $results,
        PhysicalAttempt|null $attempt = null,
        EffectOutcome|null $logical = null,
    ): void {
        if ($this->hasNoOpenAttempt($attempt, $logical)) {
            throw EffectRefused::for($step, 'the open transaction has no effect owner');
        }

        $attempt?->assertWritable($step);
        $results->chargeTurn($step, $results->effects);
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

    private function hasDifferentRootFailure(\Throwable $root, \Throwable $failure): bool
    {
        return $root !== $failure;
    }

    /**
     * @param  \PhpOption\Option<*>  $unit
     * @param  \PhpOption\Option<*>  $work
     */
    private function hasUnitAndWork(\PhpOption\Option $unit, \PhpOption\Option $work): bool
    {
        return $unit->isDefined() && $work->isDefined();
    }

    private function canRetryConflict(bool $safe, \App\Bus\Enums\EffectOutcome $outcome, \Throwable $root): bool
    {
        return $safe && $outcome === EffectOutcome::RolledBack && PhysicalAttempt::isConflict($root);
    }

    /** @phpstan-assert-if-true !=null $attempt */
    private function hasUncertainOuterOutcome(
        \App\Bus\PhysicalAttempt|null $attempt,
        \App\Bus\Enums\EffectOutcome $outcome,
    ): bool
    {
        return $attempt !== null && $attempt->isOuter && $outcome !== EffectOutcome::RolledBack;
    }

    /**
     * @phpstan-assert-if-false !=null $options
     * @phpstan-assert-if-false !=null $attempt
     */
    private function hasNoAttemptOptions(
        \App\Bus\Dtos\TransactionSetup|null $options = null,
        \App\Bus\PhysicalAttempt|null $attempt = null,
    ): bool
    {
        return $options === null || $attempt === null;
    }

    /**
     * @phpstan-assert-if-true =null $attempt
     * @phpstan-assert-if-true =null $logical
     */
    private function hasNoOpenAttempt(
        \App\Bus\PhysicalAttempt|null $attempt = null,
        \App\Bus\Enums\EffectOutcome|null $logical = null,
    ): bool
    {
        return $attempt === null && $logical === null;
    }
}
