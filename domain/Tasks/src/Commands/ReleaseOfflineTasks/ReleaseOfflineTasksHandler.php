<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReleaseOfflineTasks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\OnlineGiverReader;
use Generator;

#[Handles(ReleaseOfflineTasksCommand::class)]
final readonly class ReleaseOfflineTasksHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private OnlineGiverReader $givers) {}

    /**
     * Gives each task back to who gave it, or to anyone; a user's own tasks stay.
     *
     * @param  ReleaseOfflineTasksCommand  $command
     * @return Generator<int, HandOutTasks|WithdrawTaskNotice>
     */
    public function handle(ReleaseOfflineTasksCommand $command): Generator
    {
        if (! $this->agents->exists(AgentFilters::forActors($command->actorId))) {
            return;
        }

        $tasks = Task::query()
            ->heldBy($command->actorId)
            ->withStatuses(TaskStatus::Open, TaskStatus::Started)
            ->inPartsById();

        foreach ($tasks as $task) {
            $task->takeBack($this->givers->giverOf($task->asResource()));

            yield from WithdrawTaskNotice::forHolder($task->id, new Some($command->actorId));
            yield HandOutTasks::of($task);
        }
    }
}
