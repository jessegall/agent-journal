<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Tasks\Contracts\Tasks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;

/**
 * The reads of the tasks for other domains.
 */
final readonly class TasksApi implements Tasks
{
    /**
     * @use AccessesResources<Task, TaskResource, TaskFilters>
     */
    use AccessesResources;

    /**
     * Every task.
     *
     * @return ModelQuery<Task>
     */
    private function records(): ModelQuery
    {
        return Task::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): TaskFilters
    {
        return TaskFilters::all();
    }
}
