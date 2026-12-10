<?php

declare(strict_types=1);

namespace Domain\Profiles\Providers;

use App\Agents\Enums\AccessType;
use App\Access\Contracts\GrantRegistry;
use App\Domains\DomainServiceSelection;
use App\Processes\Contracts\StopPlanner;
use App\Processes\NoStopPreparation;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Contracts\ProfileSettingsReader;
use App\Sessions\DefaultAgentProfile;
use App\Sessions\DefaultProfileSettings;
use Domain\Profiles\Console\Commands\ImportProfileDraftCommand;
use Domain\Profiles\Console\Commands\ProfileActivateCommand;
use Domain\Profiles\Console\Commands\ProfileListCommand;
use Domain\Profiles\Console\Commands\ProfileShowCommand;
use Domain\Profiles\Console\Commands\SkillAccessCommand;
use Domain\Profiles\Contracts\ProfileScriptReader;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Scripts\ProfileScriptRevisionStatus;
use Domain\Profiles\Scripts\ProfileSessionScriptSource;
use Domain\Profiles\Scripts\ProfileStopPreparation;
use Domain\Profiles\Support\StoredAgentProfileSource;
use Domain\Scripts\Contracts\ScriptRevisionStatus;
use Domain\Scripts\Contracts\SessionScriptReader;
use Domain\Scripts\Support\EmptySessionScriptReader;
use Domain\Scripts\Support\UnretiredScriptStatus;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;

/** Supplies the profile's stored script and preparation for the session that runs it. */
final class ProfileScriptsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProfileScriptReader::class, StoredAgentProfileSource::class);

        $this->app->bind(AgentProfileReader::class, static fn (Container $app) => $app->make(DomainServiceSelection::class)
            ->choose(ProfilesDomain::class, StoredAgentProfileSource::class, DefaultAgentProfile::class));

        $this->app->bind(ProfileSettingsReader::class, static fn (Container $app) => $app->make(DomainServiceSelection::class)
            ->choose(ProfilesDomain::class, StoredAgentProfileSource::class, DefaultProfileSettings::class));

        $this->app->bind(SessionScriptReader::class, static fn (Container $app) => $app->make(DomainServiceSelection::class)
            ->choose(ProfilesDomain::class, ProfileSessionScriptSource::class, EmptySessionScriptReader::class));

        $this->app->bind(ScriptRevisionStatus::class, static fn (Container $app) => $app->make(DomainServiceSelection::class)
            ->choose(ProfilesDomain::class, ProfileScriptRevisionStatus::class, UnretiredScriptStatus::class));

        $this->app->bind(StopPlanner::class, static fn (Container $app) => $app->make(DomainServiceSelection::class)
            ->choose(ProfilesDomain::class, ProfileStopPreparation::class, NoStopPreparation::class));

        $this->commands([
            ImportProfileDraftCommand::class,
            ProfileActivateCommand::class,
            ProfileListCommand::class,
            ProfileShowCommand::class,
            SkillAccessCommand::class,
        ]);
    }

    public function boot(GrantRegistry $grants): void
    {
        $grants->allowAccesses('driver switch', ProfilePolicy::class, [AccessType::Admin]);
        $grants->allowAccesses('script rehearsal', ProfilePolicy::class, [AccessType::Admin]);

        $routes = dirname(__DIR__, 2).'/routes';
        $this->loadRoutesFrom($routes.'/pages.php');
        $this->loadRoutesFrom($routes.'/scripts.php');
    }
}
