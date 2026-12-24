<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Override;

/**
 * The reads of the tasks for other domains.
 */
final readonly class TasksApi implements Contracts\TasksApi, DomainApi
{
    /**
     * @use AccessesResources<Task, TaskResource, TaskFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(string $title, string $brief, string $holderActorId, string $projectId): TaskContract
    {
        $data = CreateTaskData::new($title, $brief, holder: $holderActorId, project: $projectId);

        return $this->commands->dispatch(new CreateTaskCommand($data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chooseStart(string $taskId, TaskStart $start): void
    {
        $this->commands->dispatch(new ChooseTaskStartCommand($taskId, $start));
    }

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
