<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Access\JournalVisibility;
use App\Deprecated\Actors\ActorProviderRegistry;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\ActorStore;
use App\Deprecated\Actors\Contracts\ActorProviderRegistration;
use App\Deprecated\Actors\Contracts\ActorRunner;
use App\Deprecated\Actors\Contracts\ActorSource;
use App\Deprecated\Actors\Contracts\ActorTypeRegistry;
use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Actors\PresenceWindow;
use App\Deprecated\Actors\SystemActor;
use App\Deprecated\Actors\SystemActorProvider;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use App\Deprecated\States\Contracts\Work\ActorStackSessionReader;
use App\Deprecated\Support\ServerClock;
use App\Deprecated\Support\Time\Contracts\ServerClock as ServerClockContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the actor contracts to this request's scoped actor store, so a long-running worker forgets the actor between
 * requests, and lets readers take ActorReference from it. The owners of actors register their presence counters, and
 * the heartbeat route is loaded here.
 *
 * @deprecated
 */
final class ActorsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->bindActorAccess();

        $this->bindPresence();
        $this->bindActorProviders();
    }

    public function boot(
        ActorProviderRegistration $actors,
        ActorTypeRegistry $types,
    ): void {
        $actors->register(SystemActor::class, SystemActorProvider::class);
        $actors->registerVisibility(SystemActor::class, JournalVisibility::class);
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
        $this->app->bind(CurrentActor::class, ActorStore::class);
        $this->app->bind(CurrentActorSetter::class, ActorStore::class);
        $this->app->bind(ActorRunner::class, ActorStore::class);
        $this->app->bind(ActorReference::class, fn (Application $app) => $app->make(CurrentActor::class)->actor());
    }

    private function bindPresence(): void
    {
        $this->app->singleton(PresenceWindow::class, $this->presenceWindow(...));

        $this->app->bind(ServerClockContract::class, ServerClock::class);
    }

    private function bindActorProviders(): void
    {
        $this->app->singleton(ActorProviderRegistry::class);
        $this->app->alias(ActorProviderRegistry::class, ActorSource::class);
        $this->app->alias(ActorProviderRegistry::class, ActorProviderRegistration::class);
        $this->app->alias(ActorProviderRegistry::class, ActorVisibility::class);
        $this->app->alias(ActorProviderRegistry::class, ActorStackSessionReader::class);
        $this->app->alias(ActorProviderRegistry::class, ActorTypeRegistry::class);
    }
}
