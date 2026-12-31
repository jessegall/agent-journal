<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\HandOutTasks\HandOutTasksCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Spatie\LaravelData\Optional;

/**
 * What other domains find of the tasks, and do with them.
 */
#[Scoped]
final readonly class TasksApi implements Contracts\TasksApi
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
    public function chooseStart(array $taskIds, TaskStart $start): void
    {
        $this->commands->dispatch(new ChooseTaskStartCommand($taskIds, $start));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function change(
        string $taskId,
        Option $title = new None(),
        Option $brief = new None(),
        Option $priority = new None(),
    ): void {
        $unchanged = Optional::create();

        $data = UpdateTaskData::new(
            title: $title->getOrElse($unchanged),
            brief: $brief->getOrElse($unchanged),
            priority: $priority->getOrElse($unchanged),
        );

        $this->commands->dispatch(new UpdateTaskCommand($taskId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function complete(string $taskId, string $outcome): void
    {
        $data = UpdateTaskData::new(status: TaskStatus::Completed, outcome: $outcome);

        $this->commands->dispatch(new UpdateTaskCommand($taskId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cancel(string $taskId, string $reason): void
    {
        $data = UpdateTaskData::new(status: TaskStatus::Cancelled, outcome: $reason);

        $this->commands->dispatch(new UpdateTaskCommand($taskId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handOut(): void
    {
        $this->commands->dispatch(new HandOutTasksCommand());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assign(string $taskId, string $holderActorId): void
    {
        $data = AssignTaskData::new($holderActorId);

        $this->commands->dispatch(new AssignTaskCommand($taskId, $data));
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
