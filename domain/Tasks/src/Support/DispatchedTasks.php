<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Delegation\Contracts\DispatchExtension;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\DelegationDomain;
use Domain\Tasks\Commands\GiveTaskToSubagent\GiveTaskToSubagentCommand;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Gives a task to the subagent that is started for it.
 */
#[RequiresOptionalDomain(DelegationDomain::class)]
final readonly class DispatchedTasks implements DispatchExtension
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
    public function textFor(DispatchAgentData $data, Actor $parent): Option
    {
        return $data->taskName()->map(fn (string $name): string => $this->textOf($name, $parent));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handOver(DispatchAgentData $data, Actor $subagent): void
    {
        foreach ($data->taskName() as $name) {
            $taskId = $this->types->idOf(Task::class, $name);

            $this->commands->dispatch(new GiveTaskToSubagentCommand($taskId, $subagent->actorId()));
        }
    }

    /**
     * What the subagent reads of the task; refused when the parent may not give it to a subagent.
     */
    private function textOf(string $name, Actor $parent): string
    {
        $task = Task::query()->lockForUpdate()->findOrFail($this->types->idOf(Task::class, $name));

        $this->access->assertMayHandOver($parent, $task);

        $this->access->assertWorksInProjectOf($parent, $task);

        $task->assertNotEnded();

        $this->holds->assertMayStart($task);

        return __('tasks.prompts.dispatched', ['task' => $task->nameForAgents()]);
    }
}
