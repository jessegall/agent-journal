<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\EngineTargetAccess;
use App\Access\Contracts\StackAdmission as StackAdmissionContract;
use App\Access\StateEvents\StateEventScope;
use App\Actors\Contracts\CurrentActor;
use App\Bus\AdvisoryLock;
use App\Bus\Transaction;
use App\States\Contracts\Work\ActorStackSessions;
use App\States\Data\StackTarget;
use App\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\DatabaseManager;

/**
 * Admission to a session's stack as a PostgreSQL session advisory lock, taken in autocommit before the operation's
 * transaction and waited for at most the deadline's lock wait; inside an open transaction it takes none. A connection
 * that cannot give the lock back is disconnected.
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
        private readonly ActorStackSessions $stackSessions,
        private readonly CurrentActor $actors,
        private readonly EngineTargetAccess $engine,
        private readonly StateEventScope $eventScope,
        private readonly Transaction $transaction,
    ) {}

    public function admit(string $sessionId, StackOperationDeadline $deadline, Closure $work): mixed
    {
        $connection = $this->databases->connection();

        if (isset($this->admitted[$sessionId]) || $this->transaction->isOpen()) {
            return $work();
        }

        $lockName = self::lockName($sessionId);

        return $this->lock->lockWithin($lockName, $deadline, function () use ($sessionId, $work): mixed {
            $this->admitted[$sessionId] = true;

            try {
                return $work();
            } finally {
                unset($this->admitted[$sessionId]);
            }
        });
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
        $sessions = $this->stackSessions->admittableSessions();
        $admitted = fn () => $this->withEventTargets($sessions, $work);

        foreach (array_reverse($sessions) as $sessionId) {
            $inner = $admitted;
            $admitted = fn () => $this->admit($sessionId, $deadline, $inner);
        }

        return $admitted();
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
}
