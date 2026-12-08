<?php

declare(strict_types=1);

namespace Domain\Tasks\Providers;

use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\ReadEntitlement;
use App\Domains\ScriptClassRegistry;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Home\HomeSourceRegistry;
use App\Http\Layouts\Agents\AgentShowPageLayout;
use App\Http\Sharing\ShellPropsRegistry;
use App\Records\Contracts\ChangeFeed;
use App\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\LogTaskRun\LogTaskRunCommand;
use Domain\Tasks\Contracts\TaskActivityRepository as TaskActivityResolverContract;
use Domain\Tasks\Contracts\TaskAssignmentRepository as TaskAssignmentResolverContract;
use Domain\Tasks\Contracts\TaskDependencyRepository as TaskDependencyResolverContract;
use Domain\Tasks\Contracts\TaskGraphSource as TaskGraphResolverContract;
use Domain\Tasks\Contracts\TaskProgressCounter as TaskProgressCounterContract;
use Domain\Tasks\Contracts\TaskRepository as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility as TaskVisibilityContract;
use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Agents\AgentTasksPage;
use Domain\Tasks\Http\Pages\Tasks\TaskBriefPage;
use Domain\Tasks\Http\Pages\Tasks\TaskCommentsPage;
use Domain\Tasks\Http\Pages\Tasks\TaskDependenciesPage;
use Domain\Tasks\Http\Pages\Tasks\TaskLogsPage;
use Domain\Tasks\Http\Pages\Tasks\TaskProofsPage;
use Domain\Tasks\Http\Support\TasksHomeSource;
use Domain\Tasks\Http\TaskPanelReader;
use Domain\Tasks\Listeners\BindTaskCheckResult;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Repositories\Support\TaskProgressCounter;
use Domain\Tasks\Repositories\Support\TaskVisibility;
use Domain\Tasks\Repositories\TaskActivityRepository;
use Domain\Tasks\Repositories\TaskAssignmentRepository;
use Domain\Tasks\Repositories\TaskDependencyRepository;
use Domain\Tasks\Repositories\TaskRepository;
use Domain\Tasks\Support\TaskChangeSource;
use Domain\Tasks\Support\TaskGraphSource;
use Domain\Tasks\Support\TaskSummaryProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the stable link names of Tasks's own models and binds the readers other domains use: to assign tasks, to
 * list them and to read one.
 */
final class TasksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TaskProgressCounterContract::class, TaskProgressCounter::class);
        $this->app->bind(TaskActivityResolverContract::class, TaskActivityRepository::class);
        $this->app->bind(TaskDependencyResolverContract::class, TaskDependencyRepository::class);
        $this->app->bind(TaskGraphResolverContract::class, TaskGraphSource::class);
        $this->app->bind(TaskVisibilityContract::class, TaskVisibility::class);
        $this->app->scoped(TaskAssignmentResolverContract::class, TaskAssignmentRepository::class);
        $this->app->scoped(TaskResolverContract::class, TaskRepository::class);
    }

    public function boot(
        ScriptClassRegistry $scriptClasses,
        ShellPropsRegistry $shellProps,
        ChildPageRegistry $children,
        ReadEntitlementRegistry $reads,
        RecordSummaryRegistryContract $summaries,
        GrantRegistry $systemEntries,
        HomeSourceRegistry $homeSources,
        ChangeFeed $changes,
    ): void {
        $scriptClasses->register(
            CreateTaskCommand::class,
            LogTaskRunCommand::class,
            TaskBlocked::class,
            TaskCancelled::class,
            TaskFinished::class,
            TaskStarted::class,
        );

        $shellProps->add(TaskPanelReader::class);
        $changes->register(TaskChangeSource::class);

        $this->registerRecordReads($reads, $summaries);
        $systemEntries->allowAccesses(BindTaskCheckResult::ENTRY, TaskPolicy::class, TaskPolicy::AUTHOR_ACCESSES);
        $homeSources->add(TasksHomeSource::class);
        $this->registerChildPages($children);
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
    }

    /**
     * Who may read a task and how a task is summed up where it is linked.
     */
    private function registerRecordReads(ReadEntitlementRegistry $reads, RecordSummaryRegistryContract $summaries): void
    {
        $readGrant = ReadEntitlement::grant(TaskPolicy::class);
        $summaries->register(Task::linkType(), TaskSummaryProvider::class);
        $this->declareReads($reads, $readGrant);
    }

    private function declareReads(ReadEntitlementRegistry $reads, ReadEntitlement $grant): void
    {
        $reads->declare('tasks_read', $grant);
        $reads->declare('tasks_list', $grant);
        $reads->declare('tasks_assigned', $grant);
    }

    private function registerChildPages(ChildPageRegistry $children): void
    {
        $children->add(AgentShowPageLayout::class, AgentTasksPage::class);
        $children->add(TaskShowPageLayout::class, TaskDependenciesPage::class);
        $children->add(TaskShowPageLayout::class, TaskLogsPage::class);
        $children->add(TaskShowPageLayout::class, TaskProofsPage::class);
        $children->add(TaskShowPageLayout::class, TaskCommentsPage::class);
        $children->add(TaskShowPageLayout::class, TaskBriefPage::class);
    }
}
