<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushActorState;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\StateStackHandler;
use Generator;

#[Handles(PushActorStateCommand::class)]
final readonly class PushActorStateHandler extends StateStackHandler
{
    /**
     * Pushes the state of this type with these values onto the actor's stack.
     *
     * @param  PushActorStateCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    public function handle(PushActorStateCommand $command, Actor $actor): Generator
    {
        $class = $this->types->classOf($command->type);
        $state = $this->builder->build($class, $command->values, $command->actorId);

        yield from $this->push($actor, $state);
    }
}
