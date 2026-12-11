<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushActorState;

use App\Engine\Actors\Contracts\Actor;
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
     * @return Generator<int, BusMessage>
     */
    public function handle(Actor $actor, PushActorStateCommand $command): Generator
    {
        $class = $this->types->classOf($command->type);
        $state = $this->builder->build($class, $command->values, $actor->getKey());

        yield from $this->push($actor, $state);
    }
}
