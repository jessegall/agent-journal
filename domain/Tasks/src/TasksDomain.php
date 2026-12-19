<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\ModelSearch;
use App\Enums\Icon;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Http\Menus\AgentTasksMenuExtension;
use Domain\Tasks\Http\Pages\ActorTasksPage;
use Domain\Tasks\Http\Pages\ChatTaskPage;
use Domain\Tasks\Http\Pages\ChatTasksPage;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Http\TaskCard;
use Domain\Tasks\Http\TaskCommentTarget;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Scripting\StatusEnum;
use Domain\Tasks\Scripting\TaskCreatedTrigger;
use Domain\Tasks\States\TasksRootState;
use Override;

/**
 * The Tasks domain: units of work and their logs.
 */
final readonly class TasksDomain implements Domain, ExtensionProvider, ScreenProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('tasks.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('tasks.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class],
            optional: [ChatDomain::class, CommentsDomain::class, ScriptsDomain::class],
        );
    }

    /**
     * The one class other domains read and write it through.
     *
     * @return class-string<Contracts\TasksApi>
     */
    public function api(): string
    {
        return TasksApi::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commands(): array
    {
        return [
            CreateTaskCommand::class,
            UpdateTaskCommand::class,
            DeleteTaskCommand::class,
            CreateTaskLogCommand::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return [
            IndexTasksTool::class,
            CreateTaskTool::class,
            UpdateTaskTool::class,
            DeleteTaskTool::class,
            CreateTaskLogTool::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function screens(): array
    {
        return [
            TasksIndexPage::class,
            TaskShowPage::class,
            ActorTasksPage::class,
            ChatTasksPage::class,
            ChatTaskPage::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordTypes(): array
    {
        return ['task' => Task::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ModelSearch(Task::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function states(): array
    {
        return [TasksRootState::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('tasks.index', __('tasks.navigation.label'), Icon::Todos, section: NavigationSection::Work, position: 10));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensions(): array
    {
        return [
            TaskCreatedTrigger::class,
            StatusEnum::class,
            TaskCard::class,
            TaskCommentTarget::class,
            AgentTasksMenuExtension::class,
        ];
    }
}
