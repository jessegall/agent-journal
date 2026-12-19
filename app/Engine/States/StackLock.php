<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\TransactionLock;
use Illuminate\Database\ConnectionInterface;

/**
 * Lets one command at a time read and change an actor's stack: a second one waits until the first has committed, so it
 * sees what that one wrote. Other actors never wait for it.
 */
final readonly class StackLock
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * Waits until no other command works on the actor's stack, and keeps it for this transaction.
     */
    public function acquire(Actor $actor): void
    {
        TransactionLock::named($this->database, "actor-stack:{$actor->actorId()}")->acquire();
    }
}
