<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\SystemEntryPolicies;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Http\Pages\Projects\Resolvers\ListedProjectsResolver;
use App\Projects\AgentProjectService;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Contracts\CurrentProject as CurrentProjectContract;
use App\Projects\Contracts\ProjectCheckouts as ProjectCheckoutsContract;
use App\Projects\Contracts\ProjectDestination as ProjectDestinationContract;
use App\Projects\Contracts\ProjectDirectory as ProjectDirectoryContract;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Contracts\ProjectRowLabel as ProjectRowLabelContract;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\CurrentProject;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\ProjectCheckouts;
use App\Projects\Project\ProjectWorktreeService;
use App\Projects\ProjectDestination;
use App\Projects\ProjectDirectory;
use App\Projects\ProjectJoinValidator;
use App\Projects\ProjectRowLabel;
use App\Projects\Support\NoRepositoryAccounts;
use App\Projects\Support\ProjectExportAttemptRetention;
use App\Providers\Concerns\LoadsCoreRoutes;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Connects projects on other machines to this journal: the owner's install lines, the URL each one opens and the
 * script it serves.
 */
final class ConnectionsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(ProjectDirectoryContract::class, ProjectDirectory::class);
        $this->app->bind(ProjectCheckoutsContract::class, ProjectCheckouts::class);
        $this->app->scoped(ListedProjectsResolver::class);
        $this->app->bind(ProjectJoinValidatorContract::class, ProjectJoinValidator::class);
        $this->app->bind(CurrentProjectContract::class, CurrentProject::class);
        $this->app->bind(ProjectRowLabelContract::class, ProjectRowLabel::class);
        $this->app->bindIf(RepositoryAccounts::class, NoRepositoryAccounts::class);
        $this->app->bind(AgentProjects::class, AgentProjectService::class);
        $this->app->bind(ProjectDestinationContract::class, ProjectDestination::class);
        $this->callAfterResolving(Schedule::class, $this->scheduleAttemptPruning(...));
    }

    private function scheduleAttemptPruning(Schedule $schedule): void
    {
        $schedule->call(fn (ProjectWorktreeService $worktrees) => $worktrees->queuePendingRemovals())->everyMinute();

        $schedule->call(fn (ProjectExportAttemptRetention $pruning) => $pruning->prune(CarbonImmutable::now()))
            ->everyMinute();
    }

    public function boot(PolicyCatalogue $policies, SystemEntryPolicies $entries): void
    {
        $entries->allow(ConnectFoundFolder::ENTRY, ConnectionsPolicy::class);

        $policies->register('Core', new PolicyDefinition(
            ConnectionsPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
        ));
    }
}
