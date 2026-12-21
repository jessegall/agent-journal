<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Delegation\Contracts\DispatchedTaskSource;
use Domain\Delegation\DelegationDomain;
use Domain\Tasks\Commands\GiveTaskToSubagent\GiveTaskToSubagentCommand;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Gives a task to the subagent that is started for it.
 */
#[RequiresOptionalDomain(DelegationDomain::class)]
final readonly class DispatchedTasks implements DispatchedTaskSource
{
    public function __construct(
        private RecordTypeRegistry $types,
        private TaskAccess $access,
        private TaskStartHolds $holds,
        private CommandBus $commands,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idGivenBy(string $name, Actor $parent): string
    {
        $task = Task::query()->lockForUpdate()->findOrFail($this->types->idOf(Task::class, $name));

        $this->access->assertMayHandOver($parent, $task);

        $this->access->assertWorksInProjectOf($parent, $task);

        $task->assertNotEnded();

        $this->holds->assertMayStart($task);

        return $task->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textOf(string $taskId): string
    {
        $task = Task::query()->findOrFail($taskId);

        return __('tasks.prompts.dispatched', [
            'task' => $task->nameForAgents(),
            'brief' => $task->brief->getOrElse(''),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function giveTo(string $taskId, string $subagentActorId): void
    {
        $this->commands->dispatch(new GiveTaskToSubagentCommand($taskId, $subagentActorId));
    }
}
