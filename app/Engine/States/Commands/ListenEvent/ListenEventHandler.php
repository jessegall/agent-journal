<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenEvent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\States\StackHandler;
use Generator;

#[Handles(ListenEventCommand::class)]
final readonly class ListenEventHandler extends StackHandler
{
    /**
     * Sends the event to the actor's states.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(Actor $actor, ListenEventCommand $command): Generator
    {
        $method = 'on'.Reflector::of($command->event)->shortName();

        yield from $this->walkStack($actor, $method, $command->event);
    }
}
