<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Access\CommandPermissionSource;
use App\Deprecated\Access\Contracts\OperationNameCatalogue as OperationNamesContract;
use App\Deprecated\Access\OperationNameCatalogue;
use App\Deprecated\Accounts\Eloquent\AccountOwnerScope;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Deprecated\Http\Profiles\UnreadProfileRuleSource;
use App\Deprecated\Http\Support\ListReadRegistry;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Contracts\ProfileSettingsReader;
use App\Deprecated\Sessions\NoAgentProfileReader;
use App\Deprecated\Sessions\DefaultProfileSettings;
use App\Deprecated\Support\AgentImage;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the default start policy and the access grants an agent carries from its start.
 *
 * @deprecated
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
     * Every account query asks, when it runs, whether anyone acts in that request.
     */
    private function scopeAccountsToOwner(Dispatcher $events): void
    {
        $scope = new AccountOwnerScope(static fn () => Container::getInstance()->make(CurrentActor::class));

        $events->listen('eloquent.booted: '.Account::class, fn () => Account::addGlobalScope($scope));
    }

    private function bindProfileAdmission(): void
    {
        $this->app->scoped(CommandPermissionResolverContract::class, CommandPermissionSource::class);
        $this->app->bind(OperationNamesContract::class, OperationNameCatalogue::class);
    }

    private function bindProfileReads(): void
    {
        $this->app->bindIf(AgentProfileReader::class, NoAgentProfileReader::class);
        $this->app->bindIf(ProfileSettingsReader::class, DefaultProfileSettings::class);
        $this->app->bind(ProfileRuleSource::class, UnreadProfileRuleSource::class);
    }
}
