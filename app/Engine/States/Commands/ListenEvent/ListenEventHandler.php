<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenEvent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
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
        $queue = $this->queueFor($actor, [$command->event::class]);

        if ($command->restoresRoots) {
            yield from $this->queued($queue, $this->restoreRoots($actor));
        }

        $walk = $this->walkStack($actor, self::eventMethodOf($command->event), $command->event);

        $result = yield from $this->queued($queue, $walk);

        yield from $this->finishWalk($actor, $queue, $result);
    }
}
