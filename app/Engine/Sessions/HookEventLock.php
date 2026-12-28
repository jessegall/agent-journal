<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\ConnectionLock;
use Illuminate\Database\ConnectionInterface;

/**
 * Gives an actor to one worker until its waiting hooks are handled and recorded.
 */
final readonly class HookEventLock
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * Takes the lock of the actor when it is free, and says whether it did.
     */
    public function hasTaken(string $actorId): bool
    {
        return $this->lockOf($actorId)->tryAcquire();
    }

    /**
     * Lets go of the lock of the actor.
     */
    public function release(string $actorId): void
    {
        $this->lockOf($actorId)->release();
    }

    /**
     * The lock under the name of the actor.
     */
    private function lockOf(string $actorId): ConnectionLock
    {
        return ConnectionLock::named($this->database, "hook-events:{$actorId}");
    }
}
