<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteFreeGoal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Presence\Contracts\PresenceReader;
use Domain\Core\Agents\Contracts\NobodyCanTakeSource;
use Domain\Core\Agents\Events\NobodyCanTakeGoal;
use Domain\Core\Agents\Jobs\HandOutGoals;
use Generator;

#[Handles(NoteFreeGoalCommand::class)]
final readonly class NoteFreeGoalHandler extends CommandHandler
{
    public function __construct(private Journal $journal, private PresenceReader $presence) {}

    /**
     * Says once that nobody can take the work when its domain says so, and offers it to the agents that are online.
     *
     * @param  NoteFreeGoalCommand  $command
     * @return Generator<int, BusMessage>
     */
    public function handle(NoteFreeGoalCommand $command): Generator
    {
        $sources = $this->journal->extensions()->implementing(NobodyCanTakeSource::class)->make();

        foreach ($sources as $source) {
            if ($source->noteNobodyCanTake($command->record)) {
                yield new NobodyCanTakeGoal($command->record);
            }
        }

        $actorIds = $this->presence->onlineActorIds();

        if ($actorIds !== []) {
            yield new HandOutGoals($actorIds);
        }
    }
}
