<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\CommandPermissionSource;
use App\Access\Contracts\OperationNameCatalogue as OperationNamesContract;
use App\Access\OperationNameCatalogue;
use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Models\Account;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Http\Enums\PageData;
use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Http\Profiles\UnreadProfileRuleSource;
use App\Http\Support\ListReadRegistry;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Contracts\ProfileSettingsReader;
use App\Sessions\DefaultAgentProfile;
use App\Sessions\DefaultProfileSettings;
use App\Support\AgentImage;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the default start policy and the access grants an agent carries from its start.
 */
final class StartPolicyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->bindProfileAdmission();
        $this->bindProfileReads();

        $this->app->singleton(AgentImage::class, fn () => AgentImage::fromConfig(
            $this->app->make('config')->string('journal.agents.agent_image'),
        ));
    }

    public function boot(
        Dispatcher $events,
        ListReadRegistry $lists,
    ): void {
        $lists->register(PageData::Accounts, Account::class);

        $this->scopeAccountsToOwner($events);
    }

    /**
     * Every account query asks, when it runs, whether the actor of that request may read accounts.
     */
    private function scopeAccountsToOwner(Dispatcher $events): void
    {
        $scope = new AccountOwnerScope(
            static fn () => Container::getInstance()->make(CurrentActor::class),
            static fn () => Container::getInstance()->make(Gate::class),
        );

        $events->listen('eloquent.booted: '.Account::class, fn () => Account::addGlobalScope($scope));
    }

    private function bindProfileAdmission(): void
    {
        $this->app->scoped(CommandPermissionResolverContract::class, CommandPermissionSource::class);
        $this->app->bind(OperationNamesContract::class, OperationNameCatalogue::class);
    }

    private function bindProfileReads(): void
    {
        $this->app->bindIf(AgentProfileReader::class, DefaultAgentProfile::class);
        $this->app->bindIf(ProfileSettingsReader::class, DefaultProfileSettings::class);
        $this->app->bind(ProfileRuleSource::class, UnreadProfileRuleSource::class);
    }
}
