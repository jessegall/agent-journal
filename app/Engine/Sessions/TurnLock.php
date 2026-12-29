<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\ConnectionLock;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Container\Attributes\Scoped;

/**
 * Lets an agent run one turn at a time, on whichever worker. The database keeps the lock for the worker's connection,
 * so it is free again at once when the worker dies.
 */
#[Scoped]
final readonly class TurnLock
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * Takes the agent's lock when it is free, and says whether it did.
     */
    public function hasTaken(string $actorId): bool
    {
        return $this->lockOf($actorId)->tryAcquire();
    }

    /**
     * Lets go of the agent's lock.
     */
    public function release(string $actorId): void
    {
        $this->lockOf($actorId)->release();
    }

    /**
     * Whether a worker runs a turn of the agent now.
     */
    public function isTaken(string $actorId): bool
    {
        return $this->lockOf($actorId)->isTaken();
    }

    /**
     * The lock under the name of the agent.
     */
    private function lockOf(string $actorId): ConnectionLock
    {
        return ConnectionLock::named($this->database, "agent-turn:{$actorId}");
    }
}
