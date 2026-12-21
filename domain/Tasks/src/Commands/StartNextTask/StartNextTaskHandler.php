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
use Domain\Tasks\Support\TaskStartHolds;

#[Handles(StartNextTaskCommand::class)]
final readonly class StartNextTaskHandler extends CommandHandler
{
    /**
     * How many of the agent's next tasks are looked at for one that nothing holds back.
     */
    private const int TASKS_READ = 50;

    public function __construct(private WorkingProjectReader $projects, private TaskStartHolds $holds) {}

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
            ->limit(self::TASKS_READ)
            ->get()
            ->first($this->holds->isFree(...));

        $next = Option::fromValue($next);

        foreach ($next as $task) {
            $task->updateWith(UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        }

        return $next;
    }
}
