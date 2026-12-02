<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Tasks\Events\StartWaitRecorded;
use Domain\Tasks\Support\States\StartPayloads\TaskStartWaitStart;

/**
 * Puts a kept wait to start a task on its agent's running stacks in the wait's transaction, where it waits for the
 * task's prerequisites; an agent with no session running gets it when one opens.
 */
#[InCommandTransaction]
final readonly class PushTaskStartWaitState implements Listener
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(StartWaitRecorded $event): void
    {
        $state = $this->states->make(
            new TaskStartWaitStart($event->waitId, $event->taskId, $event->number, $event->unmet),
        );

        $this->stacks->pushFor(
            $event->actor,
            $state,
        );
    }
}
