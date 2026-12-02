<?php

declare(strict_types=1);

namespace Domain\Tasks\Providers;

use App\Access\Contracts\ReadEntitlements;
use App\Access\Contracts\SystemEntryPolicies;
use App\Access\Values\ReadEntitlement;
use App\Agents\Contracts\SubagentWorkEvidence;
use App\Connections\Contracts\Work\EnvironmentTasks as EnvironmentTasksContract;
use App\Records\Contracts\RecordSummaries;
use Domain\Tasks\Console\Commands\AssignedTasksCommand;
use Domain\Tasks\Contracts\TaskActivityResolver as TaskActivityResolverContract;
use Domain\Tasks\Contracts\TaskAssignmentResolver as TaskAssignmentResolverContract;
use Domain\Tasks\Contracts\TaskGraphResolver as TaskGraphResolverContract;
use Domain\Tasks\Contracts\TaskProgressCounter as TaskProgressCounterContract;
use Domain\Tasks\Contracts\TaskResolver as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility as TaskVisibilityContract;
use Domain\Tasks\Contracts\TaskWaitResolver as TaskWaitResolverContract;
use Domain\Tasks\Listeners\BindTaskCheckResults;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskActivityResolver;
use Domain\Tasks\Resolvers\TaskAssignmentResolver;
use Domain\Tasks\Resolvers\TaskGraphResolver;
use Domain\Tasks\Resolvers\TaskProgressCounter;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Resolvers\TaskVisibility;
use Domain\Tasks\Resolvers\TaskWaitResolver;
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
        $this->app->bind(TaskActivityResolverContract::class, TaskActivityResolver::class);
        $this->app->bind(TaskWaitResolverContract::class, TaskWaitResolver::class);
        $this->app->bind(TaskGraphResolverContract::class, TaskGraphResolver::class);
        $this->app->bind(TaskVisibilityContract::class, TaskVisibility::class);
        $this->app->scoped(TaskAssignmentResolverContract::class, TaskAssignmentResolver::class);
        $this->app->scoped(TaskResolverContract::class, TaskResolver::class);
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
