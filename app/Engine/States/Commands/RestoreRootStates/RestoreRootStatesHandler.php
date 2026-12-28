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
     * Removes the frame that says the stack was cleared and pushes the roots the actor does not hold. Mostly it holds
     * them all, and then its rules stay as they were written.
     *
     * @param  RestoreRootStatesCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch>
     */
    public function handle(RestoreRootStatesCommand $command, Actor $actor): Generator
    {
        $cleared = ActorFrame::query()->forActor($command->actorId)->forTypes([ActorFrame::CLEARED])->delete();
        $held = $this->knownFrames->stackOf($actor);

        $stack = yield from $this->pushMissingRootStates($actor);

        if ($cleared > 0 || count($stack->frames) > count($held->frames)) {
            $this->keepCard($actor);
        }
    }
}
