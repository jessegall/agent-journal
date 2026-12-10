<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\HearEvent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\States\StackHandler;
use Generator;

#[Handles(HearEventCommand::class)]
final readonly class HearEventHandler extends StackHandler
{
    /**
     * Tells the actor's states about the event.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(Actor $actor, HearEventCommand $command): Generator
    {
        $method = 'on'.Reflector::of($command->event)->shortName();

        yield from $this->walkStack($actor, $method, $command->event);
    }
}
