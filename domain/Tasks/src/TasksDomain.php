<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskHandler;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogHandler;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskHandler;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskHandler;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Domain\Tasks\Resources\TaskLogResource;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * The Tasks domain: units of work and their logs. The one way in for every other part.
 */
final readonly class TasksDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateTaskHandler::class,
            UpdateTaskHandler::class,
            DeleteTaskHandler::class,
            CreateTaskLogHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateTaskTool::class,
            UpdateTaskTool::class,
            DeleteTaskTool::class,
            CreateTaskLogTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['task' => Task::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new TaskSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('tasks.index', 'Tasks', Icon::Tasks),
        );
    }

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
     * Gives the task with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Task
    {
        return Task::query()->withId($id)->firstOrFail();
    }

    /**
     * Every task, newest number first, for a list page to page.
     *
     * @return Builder<Task>
     */
    public function listQuery(): Builder
    {
        return Task::query()->newestNumberFirst();
    }

    /**
     * The task's log, in order.
     *
     * @return Collection<int, TaskLog>
     */
    public function logsOf(Task $task): Collection
    {
        return $task->logs()->inOrder()->get();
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
        return $this->commands->dispatch(new UpdateTaskCommand($actor->getKey(), $taskId, $data));
    }

    /**
     * Deletes the task.
     */
    public function delete(Actor $actor, string $taskId): void
    {
        $this->commands->dispatch(new DeleteTaskCommand($actor->getKey(), $taskId));
    }

    /**
     * Writes a log line on the task and gives back its resource.
     */
    public function createLog(Actor $actor, string $taskId, CreateTaskLogData $data): TaskLogResource
    {
        return $this->commands->dispatch(new CreateTaskLogCommand($actor->getKey(), $taskId, $data));
    }
}
