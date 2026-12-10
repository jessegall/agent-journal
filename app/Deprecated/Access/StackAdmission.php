<?php

declare(strict_types=1);

namespace App\Deprecated\Access;

use App\Deprecated\Access\Contracts\EngineTargetAccess;
use App\Deprecated\Access\Contracts\StackAdmission as StackAdmissionContract;
use App\Deprecated\Access\StateEvents\StateEventScope;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Contracts\AdvisoryLock;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\States\Contracts\Work\ActorStackSessionReader;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\DatabaseManager;

/**
 * Admission to a session's stack as a PostgreSQL session advisory lock, taken in autocommit before the operation's
 * transaction and waited for at most the deadline's lock wait; inside an open transaction it takes none. A connection
 * that cannot give the lock back is disconnected.
 *
 * @deprecated
 */
final class StackAdmission implements StackAdmissionContract
{
    /**
     * @var array<string, true>
     */
    private array $admitted = [];

    public function __construct(
        private readonly DatabaseManager $databases,
        private readonly AdvisoryLock $lock,
        private readonly ActorStackSessionReader $stackSessions,
        private readonly CurrentActor $actors,
        private readonly EngineTargetAccess $engine,
        private readonly StateEventScope $eventScope,
        private readonly Transaction $transaction,
    ) {}

    public function admit(string $sessionId, StackOperationDeadline $deadline, Closure $work): mixed
    {
        $connection = $this->databases->connection();

        if ($this->hasOpenAdmission($sessionId)) {
            return $work();
        }

        $lockName = self::lockName($sessionId);

        return $this->lock->lockWithin($lockName, $deadline, fn (): mixed => $this->runAdmitted($sessionId, $work));
    }

    /**
     * The name of the advisory lock that admits one operation at a time to a session's stack.
     */
    public static function lockName(string $sessionId): string
    {
        return "stack:{$sessionId}";
    }

    /**
     * Admits the operation to the stacks its actor works on, in sorted order, before its transaction opens; an
     * actor that works on no stack runs as it is.
     */
    public function admitCaller(StackOperationDeadline $deadline, Closure $work): mixed
    {
        $sessions = $this->stackSessions->sessionsAllowedToStart();

        return $this->admittedInOrder($sessions, $sessions, $deadline, $work);
    }

    /**
     * @template TResult
     *
     * @param  list<string>  $sessions
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function withEventTargets(array $sessions, Closure $work): mixed
    {
        if (! $this->actors->hasActor()) {
            return $this->eventScope->admit([], $work);
        }

        $actor = $this->actors->actor();

        $grant = $this->engine->frameGrantFor($actor);

        if ($grant->isDefined()) {
            return $this->eventScope->admitFrame($grant->get(), $work);
        }

        $targets = array_map(fn (string $session) => new StackTarget($actor->id, $session), $sessions);

        return $this->eventScope->admit($targets, $work);
    }

    /**
     * Admits the first of the remaining sessions around the rest, so the stacks are held in sorted order, then runs
     * the work with every session as an event target.
     *
     * @template TResult
     *
     * @param  list<string>  $remaining
     * @param  list<string>  $sessions
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function admittedInOrder(array $remaining, array $sessions, StackOperationDeadline $deadline, Closure $work): mixed
    {
        if (! $this->hasRemaining($remaining)) {
            return $this->withEventTargets($sessions, $work);
        }

        $rest = array_slice($remaining, 1);

        return $this->admit($remaining[0], $deadline, fn () => $this->admittedInOrder($rest, $sessions, $deadline, $work));
    }

    /**
     * Runs the work with the session's stack marked admitted, and clears the mark however the work ends.
     */
    private function runAdmitted(string $sessionId, Closure $work): mixed
    {
        $this->admitted[$sessionId] = true;

        try {
            return $work();
        } finally {
            unset($this->admitted[$sessionId]);
        }
    }

    /**
     * @param  array<array-key, mixed>  $remaining
     *
     * @phpstan-assert-if-true !array{} $remaining
     */
    private function hasRemaining(array $remaining): bool
    {
        return $remaining !== [];
    }

    private function hasOpenAdmission(string $sessionId): bool
    {
        return isset($this->admitted[$sessionId]) || $this->transaction->isOpen();
    }
}
