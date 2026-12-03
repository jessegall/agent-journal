<?php

declare(strict_types=1);

namespace Domain\Tasks\Providers;

use App\Access\Contracts\ReadEntitlements;
use App\Access\Contracts\SystemEntryPolicies;
use App\Access\Dtos\ReadEntitlement;
use App\Agents\Contracts\SubagentWorkEvidence;
use App\Projects\Contracts\Work\EnvironmentTasks as EnvironmentTasksContract;
use App\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use Domain\Tasks\Contracts\TaskActivityRepository as TaskActivityResolverContract;
use Domain\Tasks\Contracts\TaskAssignmentRepository as TaskAssignmentResolverContract;
use Domain\Tasks\Contracts\TaskGraphQuery as TaskGraphResolverContract;
use Domain\Tasks\Contracts\TaskProgressCounter as TaskProgressCounterContract;
use Domain\Tasks\Contracts\TaskRepository as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility as TaskVisibilityContract;
use Domain\Tasks\Contracts\TaskWaitRepository as TaskWaitResolverContract;
use Domain\Tasks\Listeners\BindTaskCheckResults;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Queries\TaskGraphQuery;
use Domain\Tasks\Repositories\Support\TaskProgressCounter;
use Domain\Tasks\Repositories\Support\TaskVisibility;
use Domain\Tasks\Repositories\TaskActivityRepository;
use Domain\Tasks\Repositories\TaskAssignmentRepository;
use Domain\Tasks\Repositories\TaskRepository;
use Domain\Tasks\Repositories\TaskWaitRepository;
use Domain\Tasks\Support\EnvironmentTaskReader;
use Domain\Tasks\Support\SubagentTaskEvidence;
use Domain\Tasks\Support\TaskSummaries;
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
        $this->app->bind(TaskWaitResolverContract::class, TaskWaitRepository::class);
        $this->app->bind(TaskGraphResolverContract::class, TaskGraphQuery::class);
        $this->app->bind(TaskVisibilityContract::class, TaskVisibility::class);
        $this->app->scoped(TaskAssignmentResolverContract::class, TaskAssignmentRepository::class);
        $this->app->scoped(TaskResolverContract::class, TaskRepository::class);
        $this->app->scoped(EnvironmentTasksContract::class, EnvironmentTaskReader::class);
        $this->app->tag([SubagentTaskEvidence::class], SubagentWorkEvidence::TAG);
    }

    public function boot(
        ReadEntitlements $reads,
        RecordSummaryRegistryContract $summaries,
        SystemEntryPolicies $systemEntries,
    ): void {
        $readGrant = ReadEntitlement::grant(TaskPolicy::class);

        $summaries->register(Task::linkType(), TaskSummaries::class);
        $reads->declare('tasks_read', $readGrant);
        $reads->declare('tasks_list', $readGrant);
        $reads->declare('tasks_assigned', $readGrant);
        $systemEntries->allow(BindTaskCheckResults::ENTRY, TaskPolicy::class);
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');

    }
}
