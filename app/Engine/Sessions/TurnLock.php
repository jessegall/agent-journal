<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Database\ConnectionInterface;

/**
 * Lets an agent run one turn at a time, on whichever worker. The database keeps the lock for the worker's connection,
 * so it is free again at once when the worker dies.
 */
final readonly class TurnLock
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * Takes the agent's lock when it is free, and says whether it did.
     */
    public function hasTaken(string $actorId): bool
    {
        return $this->isGranted('select pg_try_advisory_lock(hashtextextended(?, 0)) as granted', $actorId);
    }

    /**
     * Lets go of the agent's lock.
     */
    public function release(string $actorId): void
    {
        $this->isGranted('select pg_advisory_unlock(hashtextextended(?, 0)) as granted', $actorId);
    }

    /**
     * Whether a worker runs a turn of the agent now.
     */
    public function isTaken(string $actorId): bool
    {
        if (! $this->hasTaken($actorId)) {
            return true;
        }

        $this->release($actorId);

        return false;
    }

    /**
     * Whether the database grants what the query requests of the agent's lock.
     */
    private function isGranted(string $query, string $actorId): bool
    {
        $result = $this->database->selectOne($query, ["agent-turn:{$actorId}"]);

        return (bool) $result->granted;
    }
}
