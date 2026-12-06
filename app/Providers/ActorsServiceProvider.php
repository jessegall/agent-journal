<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\AuthorizerProviderRegistry;
use App\Access\Contracts\AuthorizerProviderRegistry as AuthorizerProviderRegistryContract;
use App\Access\Contracts\CurrentAuthorizer as CurrentAuthorizerContract;
use App\Access\Contracts\PolicyCatalogue as PolicyCatalogueContract;
use App\Access\Contracts\ReadEntitlementRegistry as ReadEntitlementsContract;
use App\Access\Contracts\SystemEntryPolicyRegistry as SystemEntryPoliciesContract;
use App\Access\Contracts\TargetAuthorizer as TargetAuthorizerContract;
use App\Access\CurrentAuthorizer;
use App\Access\JournalVisibility;
use App\Access\PolicyCatalogue;
use App\Access\ReadEntitlementRegistry;
use App\Access\System\SystemAuthorizerProvider;
use App\Access\System\SystemEntryPolicyRegistry;
use App\Access\TargetAuthorizer;
use App\Actors\ActiveActorCounterRegistry;
use App\Actors\ActorProviderRegistry;
use App\Actors\ActorReference;
use App\Actors\ActorStore;
use App\Actors\Contracts\ActiveActorCounterRegistry as ActiveActorCounterRegistryContract;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Actors\Contracts\ActorProviderRegistration;
use App\Actors\Contracts\ActorRepository;
use App\Actors\Contracts\ActorRunner;
use App\Actors\Contracts\ActorTypeRegistry;
use App\Actors\Contracts\ActorVisibility;
use App\Actors\Contracts\CurrentActor;
use App\Actors\Contracts\CurrentActorSetter;
use App\Actors\PresenceWindow;
use App\Actors\SystemActor;
use App\Actors\SystemActorProvider;
use App\Actors\UserPresenceCounter;
use App\Agents\Status\Contracts\UserPresenceCounter as UserPresencesContract;
use App\Inboxes\Contracts\InboxMemberPolicyRegistry as InboxMemberPolicyRegistryContract;
use App\Inboxes\InboxMemberPolicyRegistry;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\States\Contracts\Work\ActorStackSessionReader;
use App\Support\ServerClock;
use App\Support\Time\Contracts\ServerClock as ServerClockContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the actor contracts to this request's scoped actor store, so a long-running worker forgets the actor between
 * requests, and lets readers take ActorReference from it. The owners of actors register their presence counters, and
 * the heartbeat route is loaded here.
 */
final class ActorsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->bindActorAccess();

        $this->bindPresence();
        $this->bindActorProviders();
        $this->app->singleton(AuthorizerProviderRegistry::class);
        $this->app->alias(AuthorizerProviderRegistry::class, AuthorizerProviderRegistryContract::class);
        $this->app->scoped(CurrentAuthorizerContract::class, CurrentAuthorizer::class);
        $this->app->scoped(TargetAuthorizerContract::class, TargetAuthorizer::class);
    }

    public function boot(
        ActorProviderRegistration $actors,
        AuthorizerProviderRegistry $authorizers,
        ActorTypeRegistry $types,
    ): void {
        $actors->register(SystemActor::class, SystemActorProvider::class);
        $actors->registerVisibility(SystemActor::class, JournalVisibility::class);
        $authorizers->register(SystemActor::class, SystemAuthorizerProvider::class);
        $this->app->booted(fn () => $authorizers->requireEveryType($types));
        $this->loadCoreRoutes('actors/actors.php');
    }

    private function presenceWindow(Application $app): PresenceWindow
    {
        $config = $app->make('config');
        $presenceSeconds = $config->integer('journal.actors.presence_seconds');
        $heartbeatSeconds = $config->integer('journal.actors.heartbeat_seconds');
        $signedCallRefreshSeconds = $config->integer('journal.actors.signed_call_refresh_seconds');

        return new PresenceWindow($presenceSeconds, $heartbeatSeconds, $signedCallRefreshSeconds);
    }

    private function bindActorAccess(): void
    {
        $this->app->singleton(SystemEntryPolicyRegistry::class);
        $this->app->singleton(InboxMemberPolicyRegistry::class);
        $this->app->alias(InboxMemberPolicyRegistry::class, InboxMemberPolicyRegistryContract::class);
        $this->app->alias(SystemEntryPolicyRegistry::class, SystemEntryPoliciesContract::class);
        $this->app->bind(CurrentActor::class, ActorStore::class);
        $this->app->bind(CurrentActorSetter::class, ActorStore::class);
        $this->app->bind(ActorRunner::class, ActorStore::class);
        $this->app->singleton(PolicyCatalogueContract::class, PolicyCatalogue::class);
        $this->app->singleton(ReadEntitlementsContract::class, ReadEntitlementRegistry::class);
        $this->app->bind(ActorReference::class, fn (Application $app) => $app->make(CurrentActor::class)->actor());
    }

    private function bindPresence(): void
    {
        $this->app->singleton(PresenceWindow::class, $this->presenceWindow(...));

        $this->app->bind(ServerClockContract::class, ServerClock::class);
        $this->app->singleton(ActiveActorCounterRegistry::class);
        $this->app->bind(ActiveActorCounterRegistryContract::class, ActiveActorCounterRegistry::class);
        $this->app->bind(UserPresencesContract::class, UserPresenceCounter::class);
    }

    private function bindActorProviders(): void
    {
        $this->app->singleton(ActorProviderRegistry::class);
        $this->app->alias(ActorProviderRegistry::class, ActorRepository::class);
        $this->app->alias(ActorProviderRegistry::class, ActorProviderRegistration::class);
        $this->app->alias(ActorProviderRegistry::class, ActorBatchLabelProvider::class);
        $this->app->alias(ActorProviderRegistry::class, ActorVisibility::class);
        $this->app->alias(ActorProviderRegistry::class, ActorStackSessionReader::class);
        $this->app->alias(ActorProviderRegistry::class, ActorTypeRegistry::class);
    }
}
