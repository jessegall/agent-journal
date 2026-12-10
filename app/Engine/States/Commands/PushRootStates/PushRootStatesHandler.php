<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushRootStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\StackHandler;
use Generator;

#[Handles(PushRootStatesCommand::class)]
final readonly class PushRootStatesHandler extends StackHandler
{
    /**
     * Pushes the root states of the actor's type onto its stack.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(Actor $actor): Generator
    {
        yield from $this->ensureRoots($actor);
    }
}
