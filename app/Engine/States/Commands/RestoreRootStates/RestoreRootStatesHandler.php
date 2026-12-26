<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\RestoreRootStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateStackHandler;
use Generator;

#[Handles(RestoreRootStatesCommand::class)]
final readonly class RestoreRootStatesHandler extends StateStackHandler
{
    /**
     * Removes the frame that says the stack was cleared and pushes the roots the actor does not hold.
     *
     * @param  RestoreRootStatesCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    public function handle(RestoreRootStatesCommand $command, Actor $actor): Generator
    {
        ActorFrame::query()->forActor($command->actorId)->forTypes([ActorFrame::CLEARED])->delete();

        yield from $this->pushMissingRootStates($actor);

        $this->keepCard($actor);
    }
}
