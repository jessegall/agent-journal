<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\CommandAdmissionService;
use App\Access\Contracts\AuthorizerProviderRegistry;
use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Contracts\OperationNameCatalogue as OperationNamesContract;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadAdmission as ReadAdmissionContract;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Access\ReadAdmission;
use App\Access\System\SystemEntryPolicyRegistry;
use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Models\Account;
use App\Accounts\Policies\AccountPolicy;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Contracts\CommandAdmission as CommandAdmissionContract;
use App\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Http\Profiles\UnreadProfileRuleSource;
use App\Profiles\BuiltInAuthorizationCatalogue;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\OperationNameCatalogue;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileAuthorizerProvider;
use App\Profiles\Queries\CommandPermissionQuery;
use App\Profiles\Repositories\ProfileRepository;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Scripts\Contracts\ProfileScriptReader;
use App\Sessions\Contracts\ProfileRepository as ProfileRepositoryContract;
use App\Support\AgentImage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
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
        $this->callAfterResolving(Schedule::class, $this->scheduleIdleEditors(...));

        $this->app->singleton(AgentImage::class, fn () => AgentImage::fromConfig(
            $this->app->make('config')->string('journal.agents.agent_image'),
        ));
    }

    public function boot(
        AuthorizerProviderRegistry $authorizers,
        PolicyCatalogue $policies,
        Dispatcher $events,
        ReadEntitlementRegistry $reads,
        SystemEntryPolicyRegistry $systemEntries,
    ): void {
        $systemEntries->allowAccesses('idle script editor', AgentPolicy::class, AgentPolicy::AGENT_ACCESSES);
        $systemEntries->allowAccesses('script rehearsal', ProfilePolicy::class, ProfilePolicy::OWNER_ACCESSES);

        $this->declareOrientationReads($reads);

        $this->registerProfilePolicies($policies, $systemEntries);

        $this->scopeAccountsToOwner($events);

        $authorizers->register(Agent::class, ProfileAuthorizerProvider::class);
        $this->loadCoreRoutes('profiles/web.php');
    }

    private function scheduleIdleEditors(Schedule $schedule): void
    {
        $schedule->call(StopIdleScriptEditor::recoverMissed(...))->everyMinute();
    }

    /**
     * Every account query asks, when it runs, whether the actor of that request may read accounts.
     */
    private function scopeAccountsToOwner(Dispatcher $events): void
    {
        $scope = new AccountOwnerScope(
            static fn () => Container::getInstance()->make(CurrentActor::class),
            static fn () => Container::getInstance()->make(CurrentAuthorizer::class),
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
        $this->app->bind(ProfileRepositoryContract::class, ProfileRepository::class);
        $this->app->bind(ProfileRuleSource::class, UnreadProfileRuleSource::class);
        $this->app->bind(ProfileScriptReader::class, ProfileRepository::class);
    }

    private function declareOrientationReads(ReadEntitlementRegistry $reads): void
    {
        foreach (BuiltInAuthorizationCatalogue::ORIENTATION_READS as $read) {
            $reads->declare($read, ReadEntitlement::named());
        }
    }

    private function registerProfilePolicies(PolicyCatalogue $policies, SystemEntryPolicyRegistry $entries): void
    {
        $policies->register('Core', new PolicyDefinition(
            ProfilePolicy::class,
            [...ProfilePolicy::EDITOR_ACCESSES, ...ProfilePolicy::OWNER_ACCESSES],
        ));

        // A switch's replacement starts as the journal once the old session's stop is proven, on the account the
        // owner chose when they asked for the switch.
        $entries->allowAccesses('driver switch', ProfilePolicy::class, ProfilePolicy::OWNER_ACCESSES);
        $entries->allow('driver switch', AccountPolicy::class);

        $policies->register('Core', new PolicyDefinition(
            AccountPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
        ));
    }
}
