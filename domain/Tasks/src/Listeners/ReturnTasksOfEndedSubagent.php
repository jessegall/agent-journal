<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;
use Domain\Tasks\Models\Task;

/**
 * Gives the unfinished tasks of a subagent that ran in the driver of another back to its parent once it ends.
 */
final readonly class ReturnTasksOfEndedSubagent
{
    public function __construct(private AgentsApi $agents, private CommandBus $commands) {}

    /**
     * Looks only at the agent whose run ended; nothing for one that goes on in a later run.
     */
    public function handle(DriverRunEnded $ended): void
    {
        if (Task::query()->heldBy($ended->actorId)->notEnded()->doesntExist()) {
            return;
        }

        if ($this->agents->nativeGiversOf($ended->actorId) === [] || ! $this->agents->isWorkOver($ended->actorId)) {
            return;
        }

        foreach ($this->agents->findMany(AgentFilters::parentOf($ended->actorId)) as $parent) {
            $this->commands->dispatch(new ReturnTasksCommand($ended->actorId, $parent->actorId));
        }
    }
}
