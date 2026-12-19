<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;

/**
 * Gives a newly made actor the roots of its type, once the command that made it has committed.
 */
final readonly class RootStatePusher
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Pushes the root states onto the actor's stack once the actor is created.
     */
    public function handle(Actor $actor): void
    {
        $this->commands->dispatchAfterCommit(new PushRootStatesCommand($actor->actorId()));
    }
}
