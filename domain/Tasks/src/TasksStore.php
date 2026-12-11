<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskLogResource;
use Domain\Tasks\Resources\TaskResource;
use PhpOption\Option;

/**
 * The reads and writes of the Tasks domain.
 */
final readonly class TasksStore implements ResourceStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The task with the id, if there is one.
     *
     * @return Option<Task>
     */
    public function find(string $id): Option
    {
        return Task::findById($id);
    }

    /**
     * Returns the task with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Task
    {
        return Task::query()->findOrFail($id);
    }

    // ----------[ Writes ]----------

    /**
     * Creates a task for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateTaskData $data): TaskResource
    {
        return $this->commands->dispatch(new CreateTaskCommand($actor->getKey(), $data));
    }

    /**
     * Updates the task and gives back its resource.
     */
    public function update(Actor $actor, string $taskId, UpdateTaskData $data): TaskResource
    {
        return $this->commands->dispatch(new UpdateTaskCommand(
            $taskId,
            $data,
        ));
    }

    /**
     * Deletes the task.
     */
    public function delete(Actor $actor, string $taskId): void
    {
        $this->commands->dispatch(new DeleteTaskCommand($taskId));
    }

    /**
     * Writes a log line on the task and gives back its resource.
     */
    public function createLog(Actor $actor, string $taskId, CreateTaskLogData $data): TaskLogResource
    {
        return $this->commands->dispatch(new CreateTaskLogCommand(
            $actor->getKey(),
            $taskId,
            $data,
        ));
    }
}
