<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\TransactionLock;
use App\Engine\States\Exceptions\StackBusy;
use Illuminate\Database\ConnectionInterface;

/**
 * Lets one command at a time read and change an actor's stack: a second one waits until the first has committed, so it
 * sees what that one wrote. Other actors never wait for it.
 */
final readonly class StackLock
{
    /**
     * How many calls of one actor wait at once. Each keeps a thread of the server, which all actors and pages share.
     */
    public const int WAITING_LIMIT = 3;

    /**
     * How long a call waits, well within the time a request gets: one cut off by that limit takes its thread with it.
     */
    private const int WAIT_SECONDS = 15;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * Waits until no other command works on the actor's stack, and keeps it for this transaction.
     */
    public function acquire(Actor $actor): void
    {
        $this->lockOf($actor)->acquire();
    }

    /**
     * Waits as one of a few calls of the actor, for a short time.
     *
     * @param  Actor  $actor
     *
     * @throws StackBusy when enough calls of the actor wait already, or the stack did not come free in time
     */
    public function acquireAsOneOfFew(Actor $actor): void
    {
        if ($this->lockOf($actor)->tryAcquire()) {
            return;
        }

        if (! $this->mayWait($actor) || ! $this->lockOf($actor)->acquireWithin(self::WAIT_SECONDS)) {
            throw new StackBusy();
        }
    }

    /**
     * Whether one of the places to wait for the actor's stack was free; it stays taken for this transaction.
     */
    private function mayWait(Actor $actor): bool
    {
        return array_any(
            range(1, self::WAITING_LIMIT),
            fn (int $place): bool => $this->placeOf($actor, $place)->tryAcquire(),
        );
    }

    /**
     * The lock on the actor's stack.
     */
    private function lockOf(Actor $actor): TransactionLock
    {
        return TransactionLock::named($this->database, "actor-stack:{$actor->actorId()}");
    }

    /**
     * The lock on one of the places to wait for the actor's stack.
     */
    private function placeOf(Actor $actor, int $place): TransactionLock
    {
        return TransactionLock::named($this->database, "actor-stack-place:{$actor->actorId()}:{$place}");
    }
}
