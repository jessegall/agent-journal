<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Bus\JournalCommandDispatcher;
use App\Http\Enums\PageData;
use App\Http\Pages\Projects\Resolvers\ProjectsDataResolver;
use App\Http\Support\ListReadRegistry;
use App\Projects\Commands\QueueWorktreeRemovals\QueueWorktreeRemovalsCommand;
use App\Projects\Contracts\CurrentProject as CurrentProjectContract;
use App\Projects\Contracts\ProjectCheckoutStore as ProjectCheckoutsContract;
use App\Projects\Contracts\ProjectDestination as ProjectDestinationContract;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Contracts\RepositoryAccountSource;
use App\Projects\CurrentProject;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\ProjectCheckoutStore;
use App\Projects\ProjectDestination;
use App\Projects\ProjectJoinValidator;
use App\Projects\Support\NoRepositoryAccountSource;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Support\Resolver\ResolverFactory;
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
        $this->bindProjectAccess();
        $this->bindProjectPresentation();
        $this->callAfterResolving(Schedule::class, $this->scheduleAttemptPruning(...));
    }

    private function scheduleAttemptPruning(Schedule $schedule): void
    {
        $schedule->call(fn (JournalCommandDispatcher $commands) => $commands->run('worktree removal', new QueueWorktreeRemovalsCommand()))
            ->everyMinute()
            ->name('worktree removals')
            ->withoutOverlapping();
    }

    public function boot(PolicyCatalogue $policies, GrantRegistry $entries, ListReadRegistry $lists): void
    {
        $lists->register(PageData::Projects, ConnectionsPolicy::model());
        $entries->allow(ConnectFoundFolder::ENTRY, ConnectionsPolicy::class);

        $policies->register('Core', new PolicyDefinition(
            ConnectionsPolicy::class,
            [AccessType::View, AccessType::Create, AccessType::Update, AccessType::Delete],
        ));
    }

    private function bindProjectAccess(): void
    {
        $this->app->bind(ProjectCheckoutsContract::class, ProjectCheckoutStore::class);

        $this->app->scoped(
            ProjectsDataResolver::class,
            static fn (): ProjectsDataResolver => ResolverFactory::make(ProjectsDataResolver::class),
        );

        $this->app->bind(ProjectJoinValidatorContract::class, ProjectJoinValidator::class);
        $this->app->bind(CurrentProjectContract::class, CurrentProject::class);
    }

    private function bindProjectPresentation(): void
    {
        $this->app->bindIf(RepositoryAccountSource::class, NoRepositoryAccountSource::class);
        $this->app->bind(ProjectDestinationContract::class, ProjectDestination::class);
    }
}
