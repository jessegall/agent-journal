<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Events\ActorLeft;
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\ProjectsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Tags\TagsDomain;
use Domain\Tasks\Automation\CompletedTrigger;
use Domain\Tasks\Automation\MakeTask;
use Domain\Tasks\Automation\PackageExample;
use Domain\Tasks\Automation\ReviewExample;
use Domain\Tasks\Commands\AssignManyTasks\AssignManyTasksCommand;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\GiveTaskToAgent\GiveTaskToAgentCommand;
use Domain\Tasks\Commands\JoinTasksOfProject\JoinTasksOfProjectCommand;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Domain\Tasks\Commands\MoveTasksOfProject\MoveTasksOfProjectCommand;
use Domain\Tasks\Commands\ReadTask\ReadTaskCommand;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Commands\UndoTaskProjects\UndoTaskProjectsCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Http\ChatTaskSource;
use Domain\Tasks\Http\Extensions\ChatMessageAddress;
use Domain\Tasks\Http\Extensions\MessageTaskOffer;
use Domain\Tasks\Http\Extensions\ProjectTasksPart;
use Domain\Tasks\Http\Extensions\TaskPlaceReaderExtension;
use Domain\Tasks\Http\Extensions\TextTaskOffer;
use Domain\Tasks\Http\Menus\AgentTasksMenuExtension;
use Domain\Tasks\Http\Menus\ProjectTasksMenuExtension;
use Domain\Tasks\Http\Menus\TaskPriorityMenu;
use Domain\Tasks\Http\Menus\TaskReferenceMenuExtension;
use Domain\Tasks\Http\Pages\ActorTasksPage;
use Domain\Tasks\Http\Pages\ChatTaskPage;
use Domain\Tasks\Http\Pages\ChatTasksPage;
use Domain\Tasks\Http\Pages\ProjectTasksPage;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Http\StartedAgentTaskSource;
use Domain\Tasks\Http\TaskCard;
use Domain\Tasks\Http\TaskPanelItemSource;
use Domain\Tasks\Listeners\JoinTasksOfLinkedProject;
use Domain\Tasks\Listeners\ReleaseTasksOfDeletedHolder;
use Domain\Tasks\Listeners\ReturnTasksOfEndedAgent;
use Domain\Tasks\Listeners\ReturnTasksOfEndedWork;
use Domain\Tasks\Marks\CreatedTaskMark;
use Domain\Tasks\Mcp\Tools\AssignManyTasksTool;
use Domain\Tasks\Mcp\Tools\AssignTaskTool;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Mcp\Tools\MoveTaskTool;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskProjectChoice;
use Domain\Tasks\Overview\TaskInFocusSection;
use Domain\Tasks\Overview\TaskOverviewSection;
use Domain\Tasks\Scripting\StatusEnum;
use Domain\Tasks\Scripting\TaskCreatedTrigger;
use Domain\Tasks\States\LogReminderState;
use Domain\Tasks\States\NextTaskState;
use Domain\Tasks\States\ReadTaskState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\DispatchedTasks;
use Domain\Tasks\Support\OpenTaskSource;
use Domain\Tasks\Support\ProjectTasks;
use Domain\Tasks\Support\TaskBriefSource;
use Domain\Tasks\Support\TaskEndedSource;
use Domain\Tasks\Support\TaskWorkers;
use Override;

/**
 * The Tasks domain: units of work and their logs.
 */
#[Registers(
    models: [
        'task' => Task::class,
        'task_project_choice' => TaskProjectChoice::class,
    ],
    commands: [
        CreateTaskCommand::class,
        UpdateTaskCommand::class,
        DeleteTaskCommand::class,
        ReadTaskCommand::class,
        ReleaseTasksCommand::class,
        ChooseTaskStartCommand::class,
        StartNextTaskCommand::class,
        AssignTaskCommand::class,
        AssignManyTasksCommand::class,
        GiveTaskToAgentCommand::class,
        ReturnTasksCommand::class,
        MoveTaskCommand::class,
        MoveTasksOfProjectCommand::class,
        ChooseTaskProjectsCommand::class,
        UndoTaskProjectsCommand::class,
        JoinTasksOfProjectCommand::class,
        CreateTaskLogCommand::class,
    ],
    tools: [
        IndexTasksTool::class,
        TaskOverviewTool::class,
        CreateTaskTool::class,
        UpdateTaskTool::class,
        AssignTaskTool::class,
        AssignManyTasksTool::class,
        MoveTaskTool::class,
        DeleteTaskTool::class,
        CreateTaskLogTool::class,
    ],
    states: [TasksRootState::class, NextTaskState::class, LogReminderState::class, ReadTaskState::class],
    pages: [
        TasksIndexPage::class,
        TaskShowPage::class,
        ActorTasksPage::class,
        ProjectTasksPage::class,
        ChatTasksPage::class,
        ChatTaskPage::class,
    ],
    extensions: [
        CompletedTrigger::class,
        MakeTask::class,
        PackageExample::class,
        ReviewExample::class,
        TaskEndedSource::class,
        TaskInFocusSection::class,
        TaskOverviewSection::class,
        TaskCreatedTrigger::class,
        StatusEnum::class,
        TaskCard::class,
        CreatedTaskMark::class,
        ChatTaskSource::class,
        TaskPanelItemSource::class,
        StartedAgentTaskSource::class,
        AgentTasksMenuExtension::class,
        DispatchedTasks::class,
        OpenTaskSource::class,
        TaskBriefSource::class,
        ProjectTasks::class,
        ProjectTasksMenuExtension::class,
        ProjectTasksPart::class,
        TaskPlaceReaderExtension::class,
        TaskPriorityMenu::class,
        TaskReferenceMenuExtension::class,
        TaskWorkers::class,
        ChatMessageAddress::class,
        MessageTaskOffer::class,
        TextTaskOffer::class,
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
            required: [InboxesDomain::class, AgentsDomain::class, ProjectsDomain::class],
            optional: [
                AutomationDomain::class,
                ChatDomain::class,
                CommentsDomain::class,
                DelegationDomain::class,
                ScriptsDomain::class,
                TagsDomain::class,
            ],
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
            DriverRunEnded::class => [ReturnTasksOfEndedAgent::class],
            InboxArchived::class => [ReturnTasksOfEndedWork::class],
            InboxDeleted::class => [ReturnTasksOfEndedWork::class],
            InboxMemberRemoved::class => [ReturnTasksOfEndedWork::class],
            ProjectFolderLinked::class => [JoinTasksOfLinkedProject::class],
            ActorLeft::class => [ReleaseTasksOfDeletedHolder::class],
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
            SettingDeclaration::number(
                TasksRootState::TOOL_USES_BEFORE_READING,
                __('tasks.settings.tool_uses_before_reading.label'),
                __('tasks.settings.tool_uses_before_reading.description'),
                5,
                __('tasks.settings.tool_uses_before_reading.unit'),
            ),
            SettingDeclaration::number(
                TasksRootState::MANY_STARTED,
                __('tasks.settings.many_started.label'),
                __('tasks.settings.many_started.description'),
                5,
                __('tasks.settings.many_started.unit'),
            ),
            SettingDeclaration::number(
                TasksRootState::MANY_IN_TESTING,
                __('tasks.settings.many_in_testing.label'),
                __('tasks.settings.many_in_testing.description'),
                10,
                __('tasks.settings.many_in_testing.unit'),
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
