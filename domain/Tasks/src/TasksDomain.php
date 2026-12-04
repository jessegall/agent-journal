<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Assignments\AutoAssignerDefinition;
use App\Assignments\CandidatesDefinition;
use App\Assignments\Contracts\AssignableContributor;
use App\Assignments\Contracts\AutoAssignmentProvider;
use App\Assignments\Contracts\InternalAssignableContributor;
use App\Bus\CommandScope;
use App\Bus\Contracts\CommandMiddlewareProvider;
use App\Bus\MiddlewareDeclaration;
use App\Domains\Concerns\HasAssignables;
use App\Domains\Concerns\HasLinkRecords;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\DraftProducerProvider;
use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\StateProvider;
use App\Skills\Contracts\SkillProvider;
use App\Support\Exports;
use App\Support\SearchSource;
use Domain\Comments\CommentsDomain;
use Domain\Tasks\CommandMiddleware\RememberRefusedTaskStart;
use Domain\Tasks\Commands\ApplyTaskWaits\ApplyTaskWaitsCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Contracts\TaskAssignmentRepository;
use Domain\Tasks\Contracts\TaskGraphQuery;
use Domain\Tasks\Contracts\TaskProgressCounter;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Contracts\TaskRunEndEvent;
use Domain\Tasks\Contracts\TaskStateEvent;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Data\TaskExecution;
use Domain\Tasks\Data\TaskGraph;
use Domain\Tasks\Data\TaskGraphDestinations;
use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Data\TaskGraphNode;
use Domain\Tasks\Data\TaskGraphSuggestion;
use Domain\Tasks\Data\TaskText;
use Domain\Tasks\Dtos\TaskAssignmentCompletion;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskFilters;
use Domain\Tasks\Dtos\TaskHistoryPage;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Dtos\TaskLogPage;
use Domain\Tasks\Dtos\TaskProgress;
use Domain\Tasks\Dtos\TaskProof;
use Domain\Tasks\Dtos\TaskProofPage;
use Domain\Tasks\Dtos\TaskSummary;
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Dtos\TaskWaitLink;
use Domain\Tasks\Dtos\TaskWaitPair;
use Domain\Tasks\Dtos\TaskWaits;
use Domain\Tasks\Enums\TaskHolderFilter;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Enums\TaskWaitChange;
use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskCheckRecorded;
use Domain\Tasks\Events\TaskDescribed;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskLogged;
use Domain\Tasks\Events\TaskStartCommitted;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Events\TaskWaitChanged;
use Domain\Tasks\Exceptions\TaskGraphChanged;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Exceptions\TaskWaitRefused;
use Domain\Tasks\Http\Loaders\AgentTasksLoader;
use Domain\Tasks\Mcp\Resources\TaskResource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Policies\TaskRunPolicy;
use Domain\Tasks\Policies\TaskStartWaitPolicy;
use Domain\Tasks\Repositories\Support\TaskAssignmentProvider;
use Domain\Tasks\Repositories\Support\TaskRecords;
use Domain\Tasks\Repositories\Support\TaskRunAssignmentProvider;
use Domain\Tasks\Support\Assignments\AssignedWorkProvider;
use Domain\Tasks\Support\Assignments\AutoAssigner;
use Domain\Tasks\Support\Assignments\NamedTaskCandidatesFactory;
use Domain\Tasks\Support\Assignments\OpenTaskCandidatesFactory;
use Domain\Tasks\Support\Mcp\HeldTasksOverview;
use Domain\Tasks\Support\Skills\TasksSkill;
use Domain\Tasks\Support\States\LogDueState;
use Domain\Tasks\Support\States\TaskRootState;
use Domain\Tasks\Support\States\WaitForTaskStartState;
use Domain\Tasks\Support\States\WorkOnTaskState;
use Domain\Tasks\Support\Task\TaskReferenceRecognizer;
use Domain\Tasks\Support\Task\TaskSearchAccess;
use Domain\Tasks\Support\Task\TaskSearchProvider;
use Domain\Tasks\Support\TaskDraftProducer;
use Domain\Tasks\Support\TaskLogSearchAccess;
use Domain\Tasks\Support\TaskLogSearchProvider;
use Domain\Tasks\Support\TaskType;

final class TasksDomain extends Domain implements
    AssignableContributor,
    AutoAssignmentProvider,
    BaseStateProvider,
    CommandMiddlewareProvider,
    DraftProducerProvider,
    InternalAssignableContributor,
    LinkRecordProvider,
    LoaderProvider,
    McpToolProvider,
    NavigationProvider,
    PolicyProvider,
    SkillProvider,
    StateProvider
{
    use HasAssignables;
    use HasLinkRecords;
    use HasStates;

    public function description(): string
    {
        return 'A task, its state, its log and what it waits on.';
    }

    public function draftProducers(): array
    {
        return ['task' => TaskDraftProducer::class];
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [CommentsDomain::class];
    }

    public function navigation(): array
    {
        return [NavigationItem::link('list', 'Tasks', 'tasks.list', Icon::Tasks, position: 10)];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->events(
                TaskStarted::class,
                TaskDescribed::class,
                TaskFinished::class,
                TaskBlocked::class,
                TaskCancelled::class,
                TaskStartCommitted::class,
                TaskLogged::class,
                TaskCheckRecorded::class,
                TaskWaitChanged::class,
            )
            ->contracts(
                TaskStateEvent::class,
                TaskRunEndEvent::class,
                TaskProgressCounter::class,
                TaskActivityRepository::class,
                TaskWaitRepository::class,
                TaskGraphQuery::class,
                TaskVisibility::class,
                TaskAssignmentRepository::class,
                TaskRepository::class,
            )
            ->values(
                TaskProgress::class,
                TaskHistoryPage::class,
                TaskTransition::class,
                TaskLogPage::class,
                TaskLogLine::class,
                TaskProofPage::class,
                TaskProof::class,
                TaskWaits::class,
                TaskWaitLink::class,
                TaskGraph::class,
                TaskGraphNode::class,
                TaskGraphEdge::class,
                TaskGraphSuggestion::class,
                TaskGraphDestinations::class,
                TaskWaitChange::class,
                TaskSummary::class,
                TaskAssignmentCompletion::class,
                TaskCard::class,
                TaskFilters::class,
                TaskHolderFilter::class,
                TaskList::class,
                TaskStatus::class,
                TaskExecution::class,
                TaskDetails::class,
                TaskText::class,
                TaskType::class,
            )
            ->commands(ApplyTaskWaitsCommand::class, CreateTaskCommand::class)
            ->values(TaskWaitPair::class)
            ->exceptions(TaskMissing::class, TaskGraphChanged::class, TaskWaitRefused::class)
            ->build();
    }

    public function loaders(): array
    {
        return [
            Loader::make('agent-tasks', AgentTasksLoader::class),
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                TaskPolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Admin],
            ),
            new PolicyDefinition(
                TaskRunPolicy::class,
                [AccessType::Create, AccessType::Edit],
            ),
            new PolicyDefinition(TaskStartWaitPolicy::class, [AccessType::Edit]),
        ];
    }

    /**
     * An agent's start refused on unfinished prerequisites keeps its wait once the start rolled back.
     */
    public function commandMiddleware(): array
    {
        return [
            MiddlewareDeclaration::around(
                RememberRefusedTaskStart::class,
                CommandScope::command(StartTaskCommand::class),
            ),
        ];
    }

    public function baseStates(): array
    {
        return [TaskRootState::class];
    }

    public function states(): array
    {
        return [
            TaskRootState::class,
            WorkOnTaskState::class,
            LogDueState::class,
            WaitForTaskStartState::class,
        ];
    }

    public function assignables(): array
    {
        return [Task::linkType() => TaskAssignmentProvider::class];
    }

    public function internalAssignables(): array
    {
        return [TaskRun::linkType() => TaskRunAssignmentProvider::class];
    }

    public function autoAssigners(): array
    {
        return [new AutoAssignerDefinition(TaskType::linkType(), AutoAssigner::class, AssignedWorkProvider::class)];
    }

    public function assignmentCandidates(): array
    {
        return [
            new CandidatesDefinition(
                OpenTaskCandidatesFactory::KEY,
                TaskType::linkType(),
                OpenTaskCandidatesFactory::class,
                'Open tasks',
            ),
            new CandidatesDefinition(
                NamedTaskCandidatesFactory::KEY,
                TaskType::linkType(),
                NamedTaskCandidatesFactory::class,
                'Named tasks',
            ),
        ];
    }

    public function linkRecords(): array
    {
        return [Task::linkType() => TaskRecords::class];
    }

    public function mcpResources(): array
    {
        return [TaskResource::class];
    }

    public function overviewContributions(): array
    {
        return [HeldTasksOverview::class];
    }

    public function searchables(): array
    {
        return [
            SearchSource::make(
                'task',
                'Tasks',
                TaskSearchAccess::class,
                TaskSearchProvider::class,
                TaskReferenceRecognizer::class,
            ),
            SearchSource::make('log', 'Task log lines', TaskLogSearchAccess::class, TaskLogSearchProvider::class),
        ];
    }

    public function skills(): array
    {
        return [TasksSkill::class];
    }
}
