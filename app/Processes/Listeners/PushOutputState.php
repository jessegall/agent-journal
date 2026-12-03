<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessOutputMoved;
use App\Processes\Models\ProcessRun;
use App\States\Contracts\Work\AgentStacks;
use App\States\StartPayloads\OutputStart;
use App\States\StateBuilder;

/**
 * Puts the output's state on the stack of the agent that runs it, in the same transaction as its number, so the
 * agent is notified of its result when it ends; a run of a user, or of an agent that runs no session, gets none.
 */
#[InCommandTransaction]
final readonly class PushOutputState implements Listener
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(ProcessOutputMoved $event): void
    {
        $run = ProcessRun::findForAnyActor($event->runId);
        $actor = $run->owningActor();

        if (! $actor->isAgent()) {
            return;
        }

        $start = new OutputStart($event->runId, $actor->id, $event->number);
        $this->stacks->pushFor($actor, $this->states->make($start));
    }
}
