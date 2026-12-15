<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Dtos\TaskSummary;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskLogResource;
use Domain\Tasks\Resources\TaskResource;
use PhpOption\Option;

/**
 * The reads and writes of the Tasks domain.
 */
final readonly class TasksApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The task with the id, if there is one.
     *
     * @param  string  $id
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

    /**
     * The first few tasks that have not ended, lowest number first.
     *
     * @param  int  $count
     * @return list<TaskSummary>
     */
    public function firstOpen(int $count): array
    {
        $tasks = Task::query()->notEnded()->lowestNumbersFirst($count)->get();

        return array_values($tasks->map(self::summaryFromTask(...))->all());
    }

    /**
     * The summary of the task of the id; refused when there is no such task.
     */
    public function summaryOf(string $taskId): TaskSummary
    {
        $task = Task::query()->findOrFail($taskId);

        return TaskSummary::fromTask($task);
    }

    /**
     * The summaries of the tasks of the ids, by their id, read at once; a task that is gone is left out.
     *
     * @param  list<string>  $taskIds
     * @return array<string, TaskSummary>
     */
    public function summariesOf(array $taskIds): array
    {
        $tasks = Task::query()->findMany($taskIds);

        return $tasks->mapWithKeys(self::summaryEntryOf(...))->all();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a task for the actor and gives back its resource.
     */
    public function create(CreateTaskData $data): TaskResource
    {
        return $this->commands->dispatch(new CreateTaskCommand($data));
    }

    /**
     * Updates the task and gives back its resource.
     */
    public function update(string $taskId, UpdateTaskData $data): TaskResource
    {
        return $this->commands->dispatch(new UpdateTaskCommand($taskId, $data));
    }

    /**
     * Deletes the task.
     */
    public function delete(string $taskId): void
    {
        $this->commands->dispatch(new DeleteTaskCommand($taskId));
    }

    /**
     * Writes a log line on the task and gives back its resource.
     */
    public function createLog(string $taskId, CreateTaskLogData $data): TaskLogResource
    {
        return $this->commands->dispatch(new CreateTaskLogCommand($taskId, $data));
    }

    /**
     * The task's summary under its id.
     *
     * @param  Task  $task
     * @return array<string, TaskSummary>
     */
    private static function summaryEntryOf(Task $task): array
    {
        return [
            $task->id => self::summaryFromTask($task),
        ];
    }

    /**
     * The summary of one task.
     */
    private static function summaryFromTask(Task $task): TaskSummary
    {
        return TaskSummary::fromTask($task);
    }
}
