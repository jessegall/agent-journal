<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Assignments\Contracts\AssignableContributor;
use App\Bus\CommandScope;
use App\Bus\Contracts\CommandMiddlewareProvider;
use App\Bus\MiddlewareDeclaration;
use App\Domains\Concerns\HasAssignableRecords;
use App\Domains\Concerns\HasLinkRecords;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\DraftBuilderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\StateProvider;
use App\Skills\Contracts\SkillProvider;
use App\Support\SearchSource;
use Domain\Comments\CommentsDomain;
use Domain\Tasks\CommandMiddleware\RememberRefusedTaskStart;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Mcp\Resources\TaskResource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Policies\TaskStartWaitPolicy;
use Domain\Tasks\Repositories\Support\TaskAssignmentProvider;
use Domain\Tasks\Repositories\Support\TaskRecordProvider;
use Domain\Tasks\Support\Mcp\HeldTasksOverview;
use Domain\Tasks\Support\Skills\TasksSkill;
use Domain\Tasks\Support\States\LogDueState;
use Domain\Tasks\Support\States\TaskRootState;
use Domain\Tasks\Support\States\WaitForTaskStartState;
use Domain\Tasks\Support\States\WorkOnTasksState;
use Domain\Tasks\Support\Task\TaskReferenceRecognizer;
use Domain\Tasks\Support\Task\TaskSearchAccess;
use Domain\Tasks\Support\Task\TaskSearchProvider;
use Domain\Tasks\Support\TaskDraftBuilder;
use Domain\Tasks\Support\TaskLogSearchAccess;
use Domain\Tasks\Support\TaskLogSearchProvider;

final class TasksDomain extends Domain implements
    AssignableContributor,
    BaseStateProvider,
    CommandMiddlewareProvider,
    DraftBuilderProvider,
    LinkRecordProvider,
    McpToolProvider,
    NavigationProvider,
    PolicyProvider,
    SkillProvider,
    StateProvider
{
    use HasAssignableRecords;
    use HasLinkRecords;
    use HasStates;

    public function description(): string
    {
        return 'Tasks, logs and dependencies';
    }

    public function draftBuilders(): array
    {
        return ['task' => TaskDraftBuilder::class];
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

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                TaskPolicy::class,
                [
                    AccessType::Read,
                    AccessType::Create,
                    AccessType::Edit,
                    AccessType::Admin,
                    AccessType::StartTaskRun,
                    AccessType::ChangeTaskRun,
                ],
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
            WorkOnTasksState::class,
            LogDueState::class,
            WaitForTaskStartState::class,
        ];
    }

    public function assignableRecords(): array
    {
        return [Task::linkType() => TaskAssignmentProvider::class];
    }

    public function linkRecords(): array
    {
        return [Task::linkType() => TaskRecordProvider::class];
    }

    public function mcpResources(): array
    {
        return [TaskResource::class];
    }

    public function overviewContributions(): array
    {
        return [HeldTasksOverview::class];
    }

    public function searchSources(): array
    {
        return [
            SearchSource::make(
                'task',
                'Tasks',
                Icon::Tasks,
                TaskSearchAccess::class,
                TaskSearchProvider::class,
                TaskReferenceRecognizer::class,
            ),
            SearchSource::make(
                'log',
                'Task log lines',
                Icon::Reminder,
                TaskLogSearchAccess::class,
                TaskLogSearchProvider::class,
            ),
        ];
    }

    public function skills(): array
    {
        return [TasksSkill::class];
    }
}
