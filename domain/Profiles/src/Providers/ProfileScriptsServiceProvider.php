<?php

declare(strict_types=1);

namespace Domain\Profiles\Providers;

use App\Access\Contracts\GrantRegistry;
use App\Processes\Contracts\StopPlanner;
use App\Sessions\Contracts\ProfileRepository as ProfileRepositoryContract;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\Repositories\ProfileRepository;
use Domain\Profiles\Contracts\ProfileScripts;
use Domain\Profiles\Scripts\ProfileSessionScripts;
use Domain\Profiles\Scripts\ProfileScriptRevisionStatus;
use Domain\Profiles\Scripts\ProfileStopPreparation;
use Domain\Scripts\Contracts\SessionScripts;
use Domain\Scripts\Contracts\ScriptRevisionStatus;
use Illuminate\Support\ServiceProvider;

/** Supplies the profile's stored script and preparation for the session that runs it. */
final class ProfileScriptsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProfileScripts::class, ProfileRepository::class);
        $this->app->bind(ProfileRepositoryContract::class, ProfileRepository::class);
        $this->app->bind(SessionScripts::class, ProfileSessionScripts::class);
        $this->app->bind(ScriptRevisionStatus::class, ProfileScriptRevisionStatus::class);
        $this->app->bind(StopPlanner::class, ProfileStopPreparation::class);
    }

    public function boot(GrantRegistry $grants): void
    {
        $grants->allowAccesses('driver switch', ProfilePolicy::class, ProfilePolicy::OWNER_ACCESSES);
        $grants->allowAccesses('script rehearsal', ProfilePolicy::class, ProfilePolicy::OWNER_ACCESSES);

        $routes = dirname(__DIR__, 2).'/routes';
        $this->loadRoutesFrom($routes.'/pages.php');
        $this->loadRoutesFrom($routes.'/scripts.php');
    }
}
