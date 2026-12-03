<?php

declare(strict_types=1);

namespace App\Processes\Commands\AttachOutputWork;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\States\Contracts\Work\AgentStacks;
use App\States\StartPayloads\OutputStart;
use App\States\StateBuilder;

/**
 * A run of an agent gets its output's state on that agent's stack; a run of a user gets none.
 */
final readonly class AttachOutputWorkHandler implements CommandHandler
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(AttachOutputWorkCommand $command): void
    {
        $run = ProcessRun::findForAnyActor($command->runId);
        $actor = $run->owningActor();

        if (! $actor->isAgent()) {
            return;
        }

        $start = new OutputStart($command->runId, $actor->id, $command->number);
        $this->stacks->pushFor($actor, $this->states->make($start));
    }
}
