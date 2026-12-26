<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use Domain\Tasks\Models\Task;

/**
 * The tasks that were given in one go, each by its number and title.
 */
final class AssignedTasksData extends JournalData
{
    /**
     * @param  list<string>  $tasks
     */
    public function __construct(public readonly array $tasks) {}

    /**
     * The names of the tasks.
     *
     * @param  list<Task>  $tasks
     * @return self
     */
    public static function ofTasks(array $tasks): self
    {
        return self::from(['tasks' => array_map(static fn (Task $task): string => $task->nameForAgents(), $tasks)]);
    }
}
