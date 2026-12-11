<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\Contracts\CurrentActor as CurrentActorContract;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\CommandBus as CommandBusContract;
use App\Engine\Bus\Contracts\CommandMiddleware as CommandMiddlewareContract;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Bus\MessageCollector;
use App\Engine\Bus\Middleware\CommandMiddleware;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Reflection\CachedReflectorFactory;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;
use App\Engine\Reflection\ReflectorCache;
use App\Engine\Sessions\DriverRunHookLog;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Listeners\RecordShellCall;
use App\Engine\States\StateListeners;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Boots the engine and the domains built on it: the bus and its parts, the reflection cache, and each registered
 * domain's migrations, route files and listeners.
 */
final class RebuiltDomainServiceProvider extends ServiceProvider
{
    /**
     * The middleware every command passes on its way to its handler, in order.
     *
     * @var list<class-string<CommandMiddlewareContract>>
     */
    private const array MIDDLEWARE = [
        CommandMiddleware::class,
    ];

    /**
     * The engine's own listeners, by the event each handles.
     *
     * @var array<class-string, list<class-string>>
     */
    private const array ENGINE_LISTENERS = [
        HookCalled::class => [RecordShellCall::class],
        Looping::class => [RecordWorkerHeartbeat::class],
    ];

    public function register(): void
    {
        $this->app->singleton(DomainRegistry::class);
        $this->app->bind(HookLog::class, DriverRunHookLog::class);
        $this->app->when(DomainRegistry::class)->needs('$classes')->giveConfig('journal.domains', []);
        $this->app->singleton(HandlerRegistry::class);
        $this->app->singleton(ReflectorCache::class);
        $this->app->singleton(ReflectorFactory::class, CachedReflectorFactory::class);
        $this->app->singleton(CommandMiddleware::class);
        $this->app->when(CommandBus::class)->needs('$middleware')->give($this->middleware(...));
        $this->app->scoped(MessageCollector::class);
        $this->app->scoped(CurrentActor::class);
        $this->app->alias(CurrentActor::class, CurrentActorContract::class);
        $this->app->scoped(CommandBus::class);
        $this->app->alias(CommandBus::class, CommandBusContract::class);
    }

    /**
     * Loads the migrations, routes and pages, wires the listeners and maps the record types.
     */
    public function boot(DomainRegistry $domains, Dispatcher $events): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Records/migrations');
        $this->loadMigrationsFrom(dirname(__DIR__).'/Sessions/migrations');
        $this->loadMigrationsFrom(dirname(__DIR__).'/Drivers/Accounts/migrations');
        $this->loadMigrationsFrom(dirname(__DIR__).'/Settings/migrations');
        $this->loadMigrationsFrom(dirname(__DIR__).'/Shell/migrations');
        $this->loadMigrationsFrom(dirname(__DIR__).'/States/migrations');
        $this->listenAll($events, self::ENGINE_LISTENERS);
        $recordTypes = [];

        foreach ($domains->domains() as $domain) {
            $recordTypes = [
                ...$recordTypes,
                ...$domain->recordTypes(),
            ];

            $this->loadMigrationsFrom($domain->migrations());

            foreach ($domain->routes() as $routes) {
                Route::middleware(['web', 'auth'])->group($routes);
            }

            $pagePaths = [
                ...config('inertia.pages.paths'),
                self::pagesOf($domain),
            ];

            config(['inertia.pages.paths' => $pagePaths]);

            $this->listenAll($events, $domain->listeners());
        }

        Relation::enforceMorphMap($recordTypes);
        $this->app->make(StateListeners::class)->listenOn($events);
    }

    /**
     * Registers each listener for its event, making the listener when the event is raised.
     *
     * @param  array<class-string, list<class-string>>  $listeners
     */
    private function listenAll(Dispatcher $events, array $listeners): void
    {
        foreach ($listeners as $event => $eventListeners) {
            foreach ($eventListeners as $listener) {
                $events->listen($event, new RequestContainerListener($listener));
            }
        }
    }

    /**
     * The command middleware, made in their order.
     *
     * @return list<CommandMiddlewareContract>
     */
    private function middleware(): array
    {
        return array_map($this->app->make(...), self::MIDDLEWARE);
    }

    /**
     * The folder of a domain's Vue pages, under the domain's folder, where Inertia finds the components its pages name.
     */
    private static function pagesOf(Domain $domain): string
    {
        $source = Reflector::of($domain)->fileName()->get();

        $appPages = substr(resource_path('js/pages'), strlen(base_path()));

        return dirname($source, 2).$appPages;
    }
}
