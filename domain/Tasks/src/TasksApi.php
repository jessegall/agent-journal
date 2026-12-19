<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Dto\TaskSummary;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskLogResource;
use Domain\Tasks\Resources\TaskResource;
use Spatie\LaravelData\Optional;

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
     * @return Option<TaskResource>
     */
    public function find(string $id): Option
    {
        return Task::findById($id)->map(static fn (Task $task): TaskResource => $task->asResource());
    }

    /**
     * Returns the task with the id, and fails when there is none.
     */
    public function findOrFail(string $id): TaskResource
    {
        return Task::query()->findOrFail($id)->asResource();
    }

    /**
     * The first few tasks that have not ended and are not among the excluded ids, lowest number first.
     *
     * @param  int  $count
     * @param  list<string>  $excludedIds
     * @return list<TaskSummary>
     */
    public function firstOpen(int $count, array $excludedIds): array
    {
        $tasks = Task::query()->notEnded()->outsideIds($excludedIds)->lowestNumbersFirst($count)->get();

        return $tasks->map(TaskSummary::fromTask(...))->values()->all();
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

        return $tasks->keyBy('id')->map(TaskSummary::fromTask(...))->all();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a task for the actor and gives back its resource.
     *
     * @param  string  $title
     * @param  Option<string>  $brief
     * @return TaskResource
     */
    public function create(string $title, Option $brief = new None()): TaskResource
    {
        $data = CreateTaskData::from([
            'title' => $title,
            'brief' => $brief,
        ]);

        return $this->commands->dispatch(new CreateTaskCommand($data));
    }

    /**
     * Updates the task and gives back its resource.
     */
    public function update(
        string $taskId,
        string|Optional $title = new Optional(),
        string|Optional $brief = new Optional(),
        TaskStatus|Optional $status = new Optional(),
        string|Optional $outcome = new Optional(),
    ): TaskResource {
        $data = UpdateTaskData::from(
            [
                'title' => $title,
                'brief' => $brief,
                'status' => $status,
                'outcome' => $outcome,
            ],
        );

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
    public function createLog(string $taskId, string $text, bool $isImportant = false): TaskLogResource
    {
        $data = CreateTaskLogData::from([
            'text' => $text,
            'isImportant' => $isImportant,
        ]);

        return $this->commands->dispatch(new CreateTaskLogCommand($taskId, $data));
    }
}
