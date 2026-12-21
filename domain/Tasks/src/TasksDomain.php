<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Events\UserDeleted;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Http\ChatTaskSource;
use Domain\Tasks\Http\Menus\AgentTasksMenuExtension;
use Domain\Tasks\Http\Pages\ActorTasksPage;
use Domain\Tasks\Http\Pages\ChatTaskPage;
use Domain\Tasks\Http\Pages\ChatTasksPage;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Http\TaskCard;
use Domain\Tasks\Http\TaskPanelItemSource;
use Domain\Tasks\Listeners\ReleaseTasksOfDeletedHolder;
use Domain\Tasks\Listeners\TellWorkerOfComments;
use Domain\Tasks\Marks\CreatedTaskMark;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Overview\TaskOverviewSection;
use Domain\Tasks\Scripting\StatusEnum;
use Domain\Tasks\Scripting\TaskCreatedTrigger;
use Domain\Tasks\States\TasksRootState;
use Override;

/**
 * The Tasks domain: units of work and their logs.
 */
#[Registers(
    models: ['task' => Task::class],
    commands: [
        CreateTaskCommand::class,
        UpdateTaskCommand::class,
        DeleteTaskCommand::class,
        ReleaseTasksCommand::class,
        StartNextTaskCommand::class,
        CreateTaskLogCommand::class,
    ],
    tools: [
        IndexTasksTool::class,
        CreateTaskTool::class,
        UpdateTaskTool::class,
        DeleteTaskTool::class,
        CreateTaskLogTool::class,
    ],
    states: [TasksRootState::class],
    pages: [
        TasksIndexPage::class,
        TaskShowPage::class,
        ActorTasksPage::class,
        ChatTasksPage::class,
        ChatTaskPage::class,
    ],
    extensions: [
        TaskOverviewSection::class,
        TaskCreatedTrigger::class,
        StatusEnum::class,
        TaskCard::class,
        CreatedTaskMark::class,
        ChatTaskSource::class,
        TaskPanelItemSource::class,
        AgentTasksMenuExtension::class,
    ],
)]
final readonly class TasksDomain implements Domain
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
            required: [InboxesDomain::class, AgentsDomain::class],
            optional: [ChatDomain::class, CommentsDomain::class, ScriptsDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            AgentDeleted::class => [ReleaseTasksOfDeletedHolder::class],
            TaskLogCreated::class => [TellWorkerOfComments::class],
            UserDeleted::class => [ReleaseTasksOfDeletedHolder::class],
        ];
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
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                TasksRootState::EDITS_BEFORE_LOG,
                __('tasks.settings.edits_before_log.label'),
                __('tasks.settings.edits_before_log.description'),
                20,
                __('tasks.settings.edits_before_log.unit'),
            ),
            SettingDeclaration::switch(
                TasksRootState::AGENTS_CHOOSE,
                __('tasks.settings.agents_choose.label'),
                __('tasks.settings.agents_choose.description'),
                SettingGroup::Domain,
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'tasks.index',
                __('tasks.navigation.label'),
                Icon::Todos,
                section: NavigationSection::Work,
                position: 10,
            ),
        );
    }
}
