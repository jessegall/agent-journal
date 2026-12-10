<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;

/**
 * Gives a newly made actor the roots of its type.
 */
final readonly class PushRootStates
{
    public function __construct(private CommandBus $commands) {}

    public function handle(Actor $actor): void
    {
        $this->commands->dispatch(new PushRootStatesCommand($actor->getKey()));
    }
}
