<?php

declare(strict_types=1);

namespace Domain\Sequences\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Repositories\Support\SequenceRunReader;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;

/**
 * Puts the started run on the agent's stack in the same transaction as the start.
 */
#[InCommandTransaction]
final readonly class PushSequenceState implements Listener
{
    public function __construct(
        private SequenceRunReader $runs,
        private AgentStacks $stacks,
        private StateBuilder $states,
    ) {}

    public function handle(SequenceStarted $event): void
    {
        $state = $this->states->make(new SequenceRunStart($this->runs->followedBy($event->target, $event->runId)));

        $this->stacks->push(
            $event->target,
            $state,
        );
    }
}
