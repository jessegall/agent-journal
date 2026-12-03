<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AttachTaskStartWait;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Support\States\StartPayloads\TaskStartWaitStart;

/**
 * The wait goes on its agent's running stacks, where it waits for the task's prerequisites; an agent with no session
 * running gets it when one opens.
 */
final readonly class AttachTaskStartWaitHandler extends TaskCommandHandler
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(AttachTaskStartWaitCommand $command): void
    {
        $start = new TaskStartWaitStart($command->waitId, $command->taskId, $command->taskNumber, $command->unmet);

        $this->stacks->pushOnceFor($command->agent, $this->states->make($start));
    }
}
