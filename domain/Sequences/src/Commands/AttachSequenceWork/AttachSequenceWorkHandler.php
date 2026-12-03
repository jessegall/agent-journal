<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AttachSequenceWork;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Repositories\Support\SequenceRunReader;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;

/**
 * The run, as its agent follows it, goes on the agent's stack.
 */
final readonly class AttachSequenceWorkHandler extends SequenceCommandHandler
{
    public function __construct(
        private SequenceRunReader $runs,
        private AgentStacks $stacks,
        private StateBuilder $states,
    ) {}

    public function handle(AttachSequenceWorkCommand $command): void
    {
        $followed = $this->runs->followedBy($command->target, $command->runId);
        $this->stacks->pushOnceForSession($command->target, $this->states->make(new SequenceRunStart($followed)));
    }
}
