<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;

/**
 * The Tasks domain: units of work and their logs.
 */
final readonly class TasksDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
        ];
    }

    public function commands(): array
    {
        return [
            CreateTaskCommand::class,
            UpdateTaskCommand::class,
            DeleteTaskCommand::class,
            CreateTaskLogCommand::class,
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'task' => Task::class,
        ];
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
        return [
            TasksRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'tasks.index',
                'Tasks',
                Icon::Todos,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
