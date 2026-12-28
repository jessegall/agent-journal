<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenEvent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\States\StateStackHandler;
use Generator;

#[Handles(ListenEventCommand::class)]
final readonly class ListenEventHandler extends StateStackHandler
{
    /**
     * Sends the event to the actor's states.
     *
     * @param  ListenEventCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    public function handle(ListenEventCommand $command, Actor $actor): Generator
    {
        $method = 'on'.Reflector::of($command->event)->shortName();

        if ($this->quiet->isQuietAt($actor, $method, $command->event)) {
            return;
        }

        $result = yield from $this->walkStack($actor, $method, $command->event);

        $this->keepCard($actor, $result->statesLeft());
    }
}
