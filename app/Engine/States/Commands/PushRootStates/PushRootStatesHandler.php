<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushRootStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\StateStackHandler;
use Generator;

#[Handles(PushRootStatesCommand::class)]
final readonly class PushRootStatesHandler extends StateStackHandler
{
    /**
     * Pushes the root states of the actor's type onto its stack.
     *
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    public function handle(Actor $actor): Generator
    {
        yield from $this->pushMissingRootStates($actor);

        $this->keepCard($actor);
    }
}
