<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\CommandAdmissions;
use App\Access\Contracts\AuthorizerProviderRegistry;
use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Contracts\OperationNames as OperationNamesContract;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ReadAdmission as ReadAdmissionContract;
use App\Access\Contracts\ReadEntitlements;
use App\Access\Contracts\StartProfileAdmission as StartProfileAdmissionContract;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\ReadEntitlement;
use App\Access\ReadAdmission;
use App\Access\System\SystemEntryPolicies;
use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Models\Account;
use App\Accounts\Policies\AccountPolicy;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Contracts\CommandAdmission as CommandAdmissionContract;
use App\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Profiles\BuiltInAuthorizations;
use App\Profiles\Contracts\ScriptEditorConversationContribution;
use App\Profiles\EmptyScriptEditorConversation;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\OperationNames;
use App\Profiles\Policies\ProfileAdministrationPolicy;
use App\Profiles\Policies\ProfileCheckPolicy;
use App\Profiles\Policies\ProfileDraftPolicy;
use App\Profiles\ProfileAuthorizerProvider;
use App\Profiles\Queries\CommandPermissionQuery;
use App\Profiles\Repositories\ProfileRepository;
use App\Profiles\StartProfileAdmission;
use App\Profiles\UnreadProfileRules;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Scripts\Contracts\ProfileScripts;
use App\Sessions\Contracts\ProfileRepository as ProfileRepositoryContract;
use App\Sessions\Contracts\ProfileRules;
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
        $this->app->bind(StartProfileAdmissionContract::class, StartProfileAdmission::class);

        $this->app->singleton(AgentImage::class, fn () => AgentImage::fromConfig(
            $this->app->make('config')->string('journal.agents.agent_image'),
        ));
    }

    public function boot(
        AuthorizerProviderRegistry $authorizers,
        PolicyCatalogue $policies,
        Dispatcher $events,
        ReadEntitlements $reads,
        SystemEntryPolicies $systemEntries,
    ): void {
        $systemEntries->allow('idle script editor', AgentPolicy::class);
        $systemEntries->allow('script rehearsal', ProfileAdministrationPolicy::class);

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
        $this->app->bind(CommandAdmissionContract::class, CommandAdmissions::class);
        $this->app->bind(ReadAdmissionContract::class, ReadAdmission::class);
        $this->app->scoped(CommandPermissionResolverContract::class, CommandPermissionQuery::class);
        $this->app->bind(OperationNamesContract::class, OperationNames::class);
    }

    private function bindProfileReads(): void
    {
        $this->app->bind(ProfileRepositoryContract::class, ProfileRepository::class);
        $this->app->bind(ProfileRules::class, UnreadProfileRules::class);
        $this->app->bind(ProfileScripts::class, ProfileRepository::class);
        $this->app->bindIf(ScriptEditorConversationContribution::class, EmptyScriptEditorConversation::class);
    }

    private function declareOrientationReads(ReadEntitlements $reads): void
    {
        foreach (BuiltInAuthorizations::ORIENTATION_READS as $read) {
            $reads->declare($read, ReadEntitlement::named());
        }
    }

    private function registerProfilePolicies(PolicyCatalogue $policies, SystemEntryPolicies $entries): void
    {
        $policies->register('Core', new PolicyDefinition(
            ProfileAdministrationPolicy::class,
            [AccessType::Create, AccessType::Edit],
        ));

        // A switch's replacement starts as the journal once the old session's stop is proven, on the account the
        // owner chose when they asked for the switch.
        foreach ([
            ProfileAdministrationPolicy::class,
            AccountPolicy::class,
        ] as $policy) {
            $entries->allow('driver switch', $policy);
        }

        $policies->register('Core', new PolicyDefinition(
            ProfileDraftPolicy::class,
            [AccessType::Read, AccessType::Edit, AccessType::Create],
        ));

        $policies->register('Core', new PolicyDefinition(
            ProfileCheckPolicy::class,
            [AccessType::Execute, AccessType::Test],
        ));

        $policies->register('Core', new PolicyDefinition(
            AccountPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
        ));
    }
}
