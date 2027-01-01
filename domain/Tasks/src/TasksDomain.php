<?php

declare(strict_types=1);

namespace Domain\Tasks;

use Domain\Tasks\Support\TaskWords;
use Domain\Tasks\Triggers\TaskMade;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Presence\Events\ActorPresenceSigned;
use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\Events\RecordSettledEvent;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Events\ActorLeft;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Events\AutomationCheckFinished;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Events\AutomationUpdated;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\AgentTakesTasksAgain;
use Domain\Core\Agents\Events\GoalDecided;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\ProjectsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Tags\TagsDomain;
use Domain\Tasks\Triggers\LinkedTaskCompleted;
use Domain\Tasks\Automation\MakeTask;
use Domain\Tasks\Automation\OpenTaskOnCheck;
use Domain\Tasks\Automation\PackageExample;
use Domain\Tasks\Automation\ReviewExample;
use Domain\Tasks\Commands\AssignManyTasks\AssignManyTasksCommand;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\ClaimTaskWaits\ClaimTaskWaitsCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\EndTaskCheck\EndTaskCheckCommand;
use Domain\Tasks\Commands\GiveTaskToAgent\GiveTaskToAgentCommand;
use Domain\Tasks\Commands\HandOutTasks\HandOutTasksCommand;
use Domain\Tasks\Commands\JoinTasksOfProject\JoinTasksOfProjectCommand;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Domain\Tasks\Commands\MoveTasksOfProject\MoveTasksOfProjectCommand;
use Domain\Tasks\Commands\NoteTaskCheck\NoteTaskCheckCommand;
use Domain\Tasks\Commands\NoteTaskWake\NoteTaskWakeCommand;
use Domain\Tasks\Commands\ReadTask\ReadTaskCommand;
use Domain\Tasks\Commands\ReleaseOfflineTasks\ReleaseOfflineTasksCommand;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Commands\RemoveTaskWait\RemoveTaskWaitCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;
use Domain\Tasks\Commands\ReturnUnbegunTask\ReturnUnbegunTaskCommand;
use Domain\Tasks\Commands\SettleStartedTasks\SettleStartedTasksCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Commands\UndoTaskProjects\UndoTaskProjectsCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Http\ChatTaskSource;
use Domain\Tasks\Examples\TasksExample;
use Domain\Tasks\Http\Extensions\ChatMessageAddress;
use Domain\Tasks\Http\Extensions\MessageTaskOffer;
use Domain\Tasks\Http\Extensions\NewTaskSpotlight;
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
use Domain\Tasks\Http\Settings\ModelLevelsBlock;
use Domain\Tasks\Http\StartedAgentTaskSource;
use Domain\Tasks\Http\TaskCard;
use Domain\Tasks\Http\TaskFactsSource;
use Domain\Tasks\Http\TaskPanelItemSource;
use Domain\Tasks\Jobs\EndTaskChecks;
use Domain\Tasks\Jobs\ReleaseTasksOfAwayHolders;
use Domain\Tasks\Jobs\ReleaseTasksOfOfflineAgent;
use Domain\Tasks\Jobs\StartTaskChecks;
use Domain\Tasks\Listeners\FollowGoalDecision;
use Domain\Tasks\Listeners\FollowTaskCheck;
use Domain\Tasks\Listeners\JoinTasksOfLinkedProject;
use Domain\Tasks\Listeners\OpenTasksWaitingForAgent;
use Domain\Tasks\Listeners\OpenTasksWaitingForMessage;
use Domain\Tasks\Listeners\OpenTasksWaitingForRecord;
use Domain\Tasks\Listeners\ReleaseTasksOfAgentAway;
use Domain\Tasks\Listeners\ReleaseTasksOfDeletedHolder;
use Domain\Tasks\Listeners\ReturnTasksOfEndedAgent;
use Domain\Tasks\Listeners\ReturnTasksOfEndedWork;
use Domain\Tasks\Listeners\SettleAgentAtTurnEnd;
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
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Overview\TaskInFocusSection;
use Domain\Tasks\Overview\TaskOverviewSection;
use Domain\Tasks\Scripting\StatusEnum;
use Domain\Tasks\Scripting\TaskCreatedTrigger;
use Domain\Tasks\States\LogReminderState;
use Domain\Tasks\States\NextTaskState;
use Domain\Tasks\States\ReadTaskState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\DispatchedTasks;
use Domain\Tasks\Support\HeldTaskGoals;
use Domain\Tasks\Support\OpenTaskSource;
use Domain\Tasks\Support\ProfileOwnModels;
use Domain\Tasks\Support\ProjectTasks;
use Domain\Tasks\Support\TaskBriefSource;
use Domain\Tasks\Support\TaskEndedSource;
use Domain\Tasks\Support\TaskGoals;
use Domain\Tasks\Support\TaskWorkers;
use Domain\Tasks\Support\Waits\AgentWaitSource;
use Domain\Tasks\Support\Waits\ApprovedTaskChecks;
use Domain\Tasks\Support\Waits\MessageWaitSource;
use Domain\Tasks\Support\Waits\ProcessWaitSource;
use Domain\Tasks\Support\Waits\TaskChecks;
use Domain\Tasks\Support\Waits\TaskEndWaitSource;
use Domain\Tasks\Triggers\TaskGiven;
use Domain\Tasks\Triggers\TaskCompleted;
use Override;

/**
 * The Tasks domain: units of work and their logs.
 */
#[Registers(
    models: [
        'task' => Task::class,
        'task_project_choice' => TaskProjectChoice::class,
        'task_wait' => TaskWait::class,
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
        BlockTaskCommand::class,
        RemoveTaskWaitCommand::class,
        MeetTaskWaitsCommand::class,
        ReleaseOfflineTasksCommand::class,
        ClaimTaskWaitsCommand::class,
        SettleStartedTasksCommand::class,
        HandOutTasksCommand::class,
        NoteTaskWakeCommand::class,
        NoteTaskCheckCommand::class,
        EndTaskCheckCommand::class,
        ReturnUnbegunTaskCommand::class,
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
        TaskWords::class,
        TaskGoals::class,
        HeldTaskGoals::class,
        TasksExample::class,
        TaskMade::class,
        NewTaskSpotlight::class,
        LinkedTaskCompleted::class,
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
        TaskFactsSource::class,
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
        ProfileOwnModels::class,
        ModelLevelsBlock::class,
        ChatMessageAddress::class,
        MessageTaskOffer::class,
        TextTaskOffer::class,
        TaskEndWaitSource::class,
        ProcessWaitSource::class,
        AgentWaitSource::class,
        MessageWaitSource::class,
        TaskChecks::class,
        ApprovedTaskChecks::class,
        OpenTaskOnCheck::class,
        EndTaskChecks::class,
        StartTaskChecks::class,
        ReleaseTasksOfAwayHolders::class,
        TaskGiven::class,
        TaskCompleted::class,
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
                ProfilesDomain::class,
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
            AutomationUpdated::class => [FollowTaskCheck::class],
            AutomationCheckFinished::class => [FollowTaskCheck::class],
            AutomationDeleted::class => [FollowTaskCheck::class],
            AgentDeleted::class => [ReleaseTasksOfDeletedHolder::class, OpenTasksWaitingForAgent::class],
            AgentDismissed::class => [ReleaseTasksOfDeletedHolder::class],
            DriverRunEnded::class => [
                ReturnTasksOfEndedAgent::class,
                OpenTasksWaitingForAgent::class,
                SettleAgentAtTurnEnd::class,
            ],
            InboxArchived::class => [
                ReturnTasksOfEndedWork::class,
                OpenTasksWaitingForAgent::class,
                OpenTasksWaitingForMessage::class,
            ],
            InboxDeleted::class => [
                ReturnTasksOfEndedWork::class,
                OpenTasksWaitingForAgent::class,
                OpenTasksWaitingForMessage::class,
            ],
            InboxMemberRemoved::class => [ReturnTasksOfEndedWork::class, OpenTasksWaitingForAgent::class],
            MessageCreated::class => [OpenTasksWaitingForMessage::class, OpenTasksWaitingForAgent::class],
            MessageDeleted::class => [OpenTasksWaitingForMessage::class],
            ProjectFolderLinked::class => [JoinTasksOfLinkedProject::class],
            ActorLeft::class => [ReleaseTasksOfDeletedHolder::class],
            ActorPresenceWentOffline::class => [ReleaseTasksOfAgentAway::class],
            HookCalled::class => [SettleAgentAtTurnEnd::class],
            ActorPresenceSigned::class => [SettleAgentAtTurnEnd::class],
            AgentTakesTasksAgain::class => [SettleAgentAtTurnEnd::class],
            GoalDecided::class => [FollowGoalDecision::class],
            RecordSettledEvent::class => [OpenTasksWaitingForRecord::class],
            RecordDeletedEvent::class => [OpenTasksWaitingForRecord::class],
            RecordsDeletedEvent::class => [OpenTasksWaitingForRecord::class],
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
            SettingDeclaration::number(
                ReleaseTasksOfOfflineAgent::HOURS,
                __('tasks.settings.offline_hours.label'),
                __('tasks.settings.offline_hours.description'),
                24,
                __('tasks.settings.offline_hours.unit'),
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
                words: [__('tasks.navigation.words')],
            ),
        );
    }
}
