<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\CommandAdmissionService;
use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\OperationNameCatalogue as OperationNamesContract;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadAdmission as ReadAdmissionContract;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Access\ReadAdmission;
use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Models\Account;
use App\Accounts\Policies\AccountPolicy;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Contracts\CommandAdmission as CommandAdmissionContract;
use App\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Http\Profiles\UnreadProfileRuleSource;
use App\Profiles\BuiltInAuthorizationCatalogue;
use App\Profiles\OperationNameCatalogue;
use Domain\Profiles\Queries\CommandPermissionQuery;
use App\Sessions\DefaultAgentProfile;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Sessions\Contracts\ProfileRepository as ProfileRepositoryContract;
use App\Support\AgentImage;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

/**
 * Binds Core's profile reader and start selection to the stored profile revisions, loads the main start route and
 * registers the profile console commands. Saved accounts are read only by an actor granted the account read.
 */
final class ProfilesServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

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
    ): void {
        $this->declareOrientationReads($reads);

        $this->registerProfilePolicies($policies, $systemEntries);

        $this->scopeAccountsToOwner($events);
        $this->loadCoreRoutes('profiles/web.php');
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
        $this->app->scoped(CommandPermissionResolverContract::class, CommandPermissionQuery::class);
        $this->app->bind(OperationNamesContract::class, OperationNameCatalogue::class);
    }

    private function bindProfileReads(): void
    {
        $this->app->bindIf(ProfileRepositoryContract::class, DefaultAgentProfile::class);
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
            [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
        ));
    }
}
