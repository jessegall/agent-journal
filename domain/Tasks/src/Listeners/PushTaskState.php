<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Repositories\Support\TaskFinder;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;

/**
 * Puts the started run on the agent's stack in the same transaction as the start, so both commit or neither does.
 */
#[InCommandTransaction]
final readonly class PushTaskState implements Listener
{
    public function __construct(
        private TaskFinder $tasks,
        private AgentStacks $stacks,
        private StateBuilder $states,
    ) {}

    public function handle(TaskStarted $event): void
    {
        $this->stacks->activateForCaller($this->states->make(new TaskWorkStart($this->tasks->get($event->taskId))));
    }
}
