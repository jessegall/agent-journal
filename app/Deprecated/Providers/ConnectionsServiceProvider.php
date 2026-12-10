<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectsDataResolver;
use App\Deprecated\Http\Support\ListReadRegistry;
use App\Deprecated\Projects\Commands\QueueWorktreeRemovals\QueueWorktreeRemovalsCommand;
use App\Deprecated\Projects\Contracts\CurrentProject as CurrentProjectContract;
use App\Deprecated\Projects\Contracts\ProjectCheckoutStore as ProjectCheckoutsContract;
use App\Deprecated\Projects\Contracts\ProjectDestination as ProjectDestinationContract;
use App\Deprecated\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Project\ProjectCheckoutStore;
use App\Deprecated\Projects\ProjectDestination;
use App\Deprecated\Projects\ProjectJoinValidator;
use App\Deprecated\Projects\Support\NoRepositoryAccountSource;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Connects projects on other machines to this journal: the owner's install lines, the URL each one opens and the
 * script it serves.
 *
 * @deprecated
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

    public function boot(ListReadRegistry $lists): void
    {
        $lists->register(PageData::Projects, Project::class);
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
