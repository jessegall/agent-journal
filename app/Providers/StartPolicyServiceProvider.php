<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\BuiltInAuthorizationCatalogue;
use App\Access\CommandAdmissionService;
use App\Access\CommandPermissionSource;
use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\OperationNameCatalogue as OperationNamesContract;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadAdmission as ReadAdmissionContract;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Access\OperationNameCatalogue;
use App\Access\ReadAdmission;
use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Models\Account;
use App\Accounts\Policies\AccountPolicy;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Bus\Contracts\CommandAdmission as CommandAdmissionContract;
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
        PolicyCatalogue $policies,
        Dispatcher $events,
        ReadEntitlementRegistry $reads,
        GrantRegistry $systemEntries,
        ListReadRegistry $lists,
    ): void {
        $lists->register(PageData::Accounts, AccountPolicy::model());
        $this->declareOrientationReads($reads);

        $this->registerProfilePolicies($policies, $systemEntries);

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
        $this->app->bind(CommandAdmissionContract::class, CommandAdmissionService::class);
        $this->app->bind(ReadAdmissionContract::class, ReadAdmission::class);
        $this->app->scoped(CommandPermissionResolverContract::class, CommandPermissionSource::class);
        $this->app->bind(OperationNamesContract::class, OperationNameCatalogue::class);
    }

    private function bindProfileReads(): void
    {
        $this->app->bindIf(AgentProfileReader::class, DefaultAgentProfile::class);
        $this->app->bindIf(ProfileSettingsReader::class, DefaultProfileSettings::class);
        $this->app->bind(ProfileRuleSource::class, UnreadProfileRuleSource::class);
    }

    private function declareOrientationReads(ReadEntitlementRegistry $reads): void
    {
        foreach (BuiltInAuthorizationCatalogue::ORIENTATION_READS as $read) {
            $reads->declare($read, ReadEntitlement::named());
        }
    }

    private function registerProfilePolicies(PolicyCatalogue $policies, GrantRegistry $entries): void
    {
        $entries->allow('driver switch', AccountPolicy::class);

        $policies->register('Core', new PolicyDefinition(
            AccountPolicy::class,
            [AccessType::View, AccessType::Create, AccessType::Update, AccessType::Delete],
        ));
    }
}
