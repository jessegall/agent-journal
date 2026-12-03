<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ActivateTaskWork;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Repositories\Support\TaskFinder;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;

/**
 * The task's working frame becomes the caller's active work; a user has no stack and changes none.
 */
final readonly class ActivateTaskWorkHandler extends TaskCommandHandler
{
    public function __construct(
        private TaskFinder $tasks,
        private AgentStacks $stacks,
        private StateBuilder $states,
    ) {}

    public function handle(ActivateTaskWorkCommand $command): void
    {
        $this->stacks->activateForCaller($this->states->make(new TaskWorkStart($this->tasks->get($command->taskId))));
    }
}
