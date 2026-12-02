<?php

declare(strict_types=1);

namespace Domain\Tasks\Providers;

use App\Access\Contracts\ReadEntitlements;
use App\Access\Contracts\SystemEntryPolicies;
use App\Access\Data\ReadEntitlement;
use App\Agents\Contracts\SubagentWorkEvidence;
use App\Connections\Contracts\Work\EnvironmentTasks as EnvironmentTasksContract;
use App\Records\Contracts\RecordSummaries;
use Domain\Tasks\Console\Commands\AssignedTasksCommand;
use Domain\Tasks\Contracts\TaskActivityLookup as TaskActivityResolverContract;
use Domain\Tasks\Contracts\TaskAssignmentLookup as TaskAssignmentResolverContract;
use Domain\Tasks\Contracts\TaskGraphLookup as TaskGraphResolverContract;
use Domain\Tasks\Contracts\TaskLookup as TaskResolverContract;
use Domain\Tasks\Contracts\TaskProgressCounter as TaskProgressCounterContract;
use Domain\Tasks\Contracts\TaskVisibility as TaskVisibilityContract;
use Domain\Tasks\Contracts\TaskWaitLookup as TaskWaitResolverContract;
use Domain\Tasks\Listeners\BindTaskCheckResults;
use Domain\Tasks\Lookups\TaskActivityLookup;
use Domain\Tasks\Lookups\TaskAssignmentLookup;
use Domain\Tasks\Lookups\TaskGraphLookup;
use Domain\Tasks\Lookups\TaskLookup;
use Domain\Tasks\Lookups\TaskProgressCounter;
use Domain\Tasks\Lookups\TaskVisibility;
use Domain\Tasks\Lookups\TaskWaitLookup;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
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
        $this->app->bind(TaskActivityResolverContract::class, TaskActivityLookup::class);
        $this->app->bind(TaskWaitResolverContract::class, TaskWaitLookup::class);
        $this->app->bind(TaskGraphResolverContract::class, TaskGraphLookup::class);
        $this->app->bind(TaskVisibilityContract::class, TaskVisibility::class);
        $this->app->scoped(TaskAssignmentResolverContract::class, TaskAssignmentLookup::class);
        $this->app->scoped(TaskResolverContract::class, TaskLookup::class);
        $this->app->scoped(EnvironmentTasksContract::class, EnvironmentTaskReader::class);
        $this->app->tag([SubagentTaskEvidence::class], SubagentWorkEvidence::TAG);
    }

    public function boot(
        ReadEntitlements $reads,
        RecordSummaries $summaries,
        SystemEntryPolicies $systemEntries,
    ): void {
        $readGrant = ReadEntitlement::grant(TaskPolicy::class);

        $summaries->register(Task::linkType(), TaskSummaries::class);
        $reads->declare('tasks_read', $readGrant);
        $reads->declare('tasks_list', $readGrant);
        $reads->declare('tasks_assigned', $readGrant);
        $systemEntries->allow(BindTaskCheckResults::ENTRY, TaskPolicy::class);
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/agent.php');
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
        $this->commands([AssignedTasksCommand::class]);

    }
}
