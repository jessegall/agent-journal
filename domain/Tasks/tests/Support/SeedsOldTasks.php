<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\WritesRecords;

/**
 * Seeds tasks as they were before a task had a project.
 */
trait SeedsOldTasks
{
    /**
     * A task of the maker of which nobody knows the project.
     */
    #[WritesRecords('a task of an older version, from before tasks had a project')]
    private function oldTask(Actor $maker, string $title): Task
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: $title));
        $made = $this->asActor($maker, fn (): mixed => $this->dispatch($command));

        Task::query()->whereKey($made->id)->update([
            'project_id' => null,
            'place' => TaskPlace::Unknown,
        ]);

        return Task::query()->findOrFail($made->id);
    }
}
