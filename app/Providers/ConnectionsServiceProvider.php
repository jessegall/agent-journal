<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\SystemEntryPolicyRegistry;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Http\Pages\Projects\Resolvers\ProjectsResolver;
use App\Projects\AgentProjectService;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Contracts\CurrentProject as CurrentProjectContract;
use App\Projects\Contracts\ProjectCheckoutStore as ProjectCheckoutsContract;
use App\Projects\Contracts\ProjectCloneAccess;
use App\Projects\Contracts\ProjectDestination as ProjectDestinationContract;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Contracts\RepositoryAccountSource;
use App\Projects\CurrentProject;
use App\Projects\Models\Project;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\ProjectCheckoutStore;
use App\Projects\Project\ProjectWorktreeService;
use App\Projects\ProjectDestination;
use App\Projects\ProjectJoinValidator;
use App\Projects\Support\NoProjectCloneAccess;
use App\Projects\Support\NoRepositoryAccountSource;
use App\Projects\Support\ProjectExportAttemptRetention;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;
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
        $this->bindProjectAccess();
        $this->bindProjectPresentation();
        $this->callAfterResolving(Schedule::class, $this->scheduleAttemptPruning(...));
    }

    private function scheduleAttemptPruning(Schedule $schedule): void
    {
        $schedule->call(fn (ProjectWorktreeService $worktrees) => $worktrees->queuePendingRemovals())->everyMinute();

        $schedule->call(fn (ProjectExportAttemptRetention $pruning) => $pruning->prune(CarbonImmutable::now()))
            ->everyMinute();
    }

    public function boot(PolicyCatalogue $policies, SystemEntryPolicyRegistry $entries): void
    {
        $entries->allow(ConnectFoundFolder::ENTRY, ConnectionsPolicy::class);

        $policies->register('Core', new PolicyDefinition(
            ConnectionsPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
        ));
    }

    private function bindProjectAccess(): void
    {
        $this->app->bind(ProjectCheckoutsContract::class, ProjectCheckoutStore::class);
        $this->app->bindIf(ProjectCloneAccess::class, NoProjectCloneAccess::class);
        $this->app->scoped(ProjectsResolver::class, self::projectsResolver(...));
        $this->app->bind(ProjectJoinValidatorContract::class, ProjectJoinValidator::class);
        $this->app->bind(CurrentProjectContract::class, CurrentProject::class);
    }

    private function bindProjectPresentation(): void
    {
        $this->app->bindIf(RepositoryAccountSource::class, NoRepositoryAccountSource::class);
        $this->app->bind(AgentProjects::class, AgentProjectService::class);
        $this->app->bind(ProjectDestinationContract::class, ProjectDestination::class);
    }

    /**
     * The projects page resolver, built with its scoped reader here: the factory's own build goes through this binding.
     */
    private static function projectsResolver(): ProjectsResolver
    {
        $context = ResolverContext::of([]);
        $readers = ResolverFactory::readersFor(ProjectsResolver::class, $context);

        /** @var ProjectResolver<Collection<int, Project>> $projects */
        $projects = $readers['projects'];

        return new ProjectsResolver($projects);
    }
}
