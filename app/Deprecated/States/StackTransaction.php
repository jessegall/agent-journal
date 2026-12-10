<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Access\Contracts\StackAdmission;
use App\Deprecated\Access\Exceptions\StackLockTimedOut;
use App\Deprecated\Access\StateEvents\StateEventScope;
use App\Deprecated\Bus\Contracts\OuterTransactionOwner;
use App\Deprecated\Bus\Contracts\Work\UnitOfWork;
use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\Exceptions\CommandTransactionMismatch;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Projects\Contracts\Work\StackTransaction as StackTransactionContract;
use App\Deprecated\Skills\Contracts\Work\StackTransactionRunner;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Exceptions\StackTransactionRequired;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use App\Deprecated\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

/**
 * Runs one stack operation in one transaction with a lock and statement time limit set first, before any write.
 * Inside a transaction that already has its limits it joins that transaction and leaves the limits as they are.
 *
 * @deprecated
 */
final readonly class StackTransaction implements StackTransactionContract, StackTransactionRunner
{
    private const string LOCK_NOT_AVAILABLE = '55P03';

    private const string QUERY_CANCELLED = '57014';

    public function __construct(
        private ConnectionInterface $database,
        private StackOperationDeadline $deadline,
        private StackAdmission $admission,
        private StateEventScope $eventScope,
        private UnitOfWork $lifecycle,
        private ActiveEventUnitRegistry $units,
        private OuterTransactionOwner $outerOwner,
        private Transaction $transaction,
    ) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function run(Closure $work): mixed
    {
        return $this->runWithin($this->deadline, $work);
    }

    /**
     * Runs the work for one session's stack: admitted to the stack first, then in its transaction, both within the
     * deadline.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function runAdmitted(string $sessionId, StackOperationDeadline $deadline, Closure $work): mixed
    {
        return $this->admission->admit($sessionId, $deadline, fn () => $this->runWithin($deadline, $work));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function runAdmittedForTarget(StackTarget $target, StackOperationDeadline $deadline, Closure $work): mixed
    {
        return $this->runAdmitted(
            $target->sessionId,
            $deadline,
            fn () => $this->eventScope->admit([$target], $work),
        );
    }

    /**
     * @template TResult
     *
     * @param  list<StackTarget>  $targets  In admission order.
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function runForTargets(array $targets, Closure $work): mixed
    {
        return $this->admittedThenRun($targets, $work);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function runWithin(StackOperationDeadline $deadline, Closure $work): mixed
    {
        // Inside a unit already open the work joins it; a transaction with no unit gets one of its own only when its
        // owner is the registered outer owner, such as a test's own, so every stack write belongs to a unit.
        if ($this->transaction->isOpen()) {
            if ($this->units->activeFor($this->database)->isDefined()) {
                $this->assertLimitsAreSet();

                return $work();
            }

            if (! $this->outerOwner->isRegistered()) {
                throw CommandTransactionMismatch::notEnlisted('the stack transaction');
            }
        }

        return $this->runNewUnit($deadline, $work);
    }

    /**
     * Refuses a stack change outside a transaction, so it can only commit together with the work that caused it.
     */
    public function assertOpen(StackTarget $target): void
    {
        if (! $this->transaction->isOpen()) {
            throw StackTransactionRequired::forTarget($target->description());
        }
    }

    private function assertLimitsAreSet(): void
    {
        if (! $this->transaction->hasLimits()) {
            throw StackTransactionRequired::withoutLimits();
        }
    }

    /**
     * Admits the first of the targets around the rest, in admission order, then runs the work.
     *
     * @template TResult
     *
     * @param  list<StackTarget>  $targets
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function admittedThenRun(array $targets, Closure $work): mixed
    {
        if (! $this->hasTargets($targets)) {
            return $this->run($work);
        }

        $rest = array_slice($targets, 1);

        return $this->admission->admit($targets[0]->sessionId, $this->deadline, fn () => $this->admittedThenRun($rest, $work));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function runNewUnit(StackOperationDeadline $deadline, Closure $work): mixed
    {
        try {
            $options = TransactionSetup::limitedBy($deadline);

            return $this->lifecycle->run(
                $this->database,
                'the stack transaction',
                $work,
                $options,
            );
        } catch (QueryException $failure) {
            if ($this->isLockFailure($failure)) {
                throw StackLockTimedOut::after($deadline->milliseconds, $failure);
            }

            throw $failure;
        }
    }

    /**
     * @param  array<array-key, mixed>  $targets
     *
     * @phpstan-assert-if-true !array{} $targets
     */
    private function hasTargets(array $targets): bool
    {
        return $targets !== [];
    }

    private function isLockFailure(QueryException $failure): bool
    {
        return in_array($failure->getCode(), [self::LOCK_NOT_AVAILABLE, self::QUERY_CANCELLED], true);
    }
}
