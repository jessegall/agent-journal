<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Scripting\Contracts\ScriptEnumProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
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
final readonly class TasksDomain implements ActionMarkProvider, Domain, MenuExtensionProvider, RecordCardProvider, ScreenProvider, ScriptEnumProvider, ScriptTriggerProvider
{
    #[Override]
    public function title(): string
    {
        return __('tasks.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('tasks.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                AgentsDomain::class,
                ActorsDomain::class,
            ],
            optional: [
                ChatDomain::class,
            ],
        );
    }

    #[Override]
    public function menuExtensions(): array
    {
        return [
            AgentTasksMenuExtension::class,
        ];
    }

    #[Override]
    public function api(): string
    {
        return TasksApi::class;
    }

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

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('tasks.mark.request'), Icon::Todos);

        return [
            new ActionDefinition('tasks', MarkStep::Request, $line, isDefault: true),
        ];
    }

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

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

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

    #[Override]
    public function recordTypes(): array
    {
        return [
            'task' => Task::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new TaskSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [
            TasksRootState::class,
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('tasks.index', __('tasks.navigation.label'), Icon::Todos, section: NavigationSection::Work, position: 10));
    }

    #[Override]
    public function recordCards(): array
    {
        return [
            TaskCard::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            TaskCreatedTrigger::class,
        ];
    }

    #[Override]
    public function scriptEnums(): array
    {
        return [
            StatusEnum::class,
        ];
    }
}
