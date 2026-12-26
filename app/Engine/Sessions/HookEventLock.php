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
    /**
     * Has the connection commit without waiting for the disk. A hook that is lost with the database waits again, as it
     * leaves in the transaction that handles it.
     */
    private const string COMMIT_AT_ONCE = "select set_config('synchronous_commit', 'off', false)";

    public function __construct(private ConnectionInterface $database) {}

    /**
     * Takes the lock of the actor when it is free, and says whether it did.
     */
    public function hasTaken(string $actorId): bool
    {
        $isTaken = $this->lockOf($actorId)->tryAcquire();

        if ($isTaken) {
            $this->database->select(self::COMMIT_AT_ONCE);
        }

        return $isTaken;
    }

    /**
     * Waits until no worker has the actor any more, and locks it.
     */
    public function acquire(string $actorId): void
    {
        $this->lockOf($actorId)->acquire();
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
