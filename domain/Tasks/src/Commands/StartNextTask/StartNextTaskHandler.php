<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartNextTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

#[Handles(StartNextTaskCommand::class)]
final readonly class StartNextTaskHandler extends CommandHandler
{
    public function __construct(private WorkingProjectReader $projects) {}

    /**
     * Starts the task to be done first, read and locked as it is now, and gives it back; none when nothing is left for
     * the agent where it works.
     *
     * @param  StartNextTaskCommand  $command
     * @return Option<Task>
     */
    public function handle(StartNextTaskCommand $command): Option
    {
        $held = Task::query()->heldBy($command->actorId);

        if ($held->clone()->withStatuses(TaskStatus::Started)->exists()) {
            return new None();
        }

        $next = $held
            ->workableIn($this->projects->projectOf($command->actorId))
            ->withStatuses(TaskStatus::Open)
            ->nextFirst()
            ->lockForUpdate()
            ->option();

        foreach ($next as $task) {
            $task->updateWith(UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        }

        return $next;
    }
}
