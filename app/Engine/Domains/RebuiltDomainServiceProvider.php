<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\CommandBus as CommandBusContract;
use App\Engine\Bus\Contracts\CommandMiddleware;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Bus\MessageCollector;
use App\Engine\Bus\Middleware\TargetResolverMiddleware;
use App\Engine\Reflection\CachedReflectorFactory;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectorCache;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

/**
 * Boots the engine and the domains built on it: the bus and its parts, the reflection cache, and each registered domain's migrations, route
 * files and listeners, as the domain lists them.
 */
final class RebuiltDomainServiceProvider extends ServiceProvider
{
    /**
     * The middleware every command passes on its way to its handler, in order.
     *
     * @var list<class-string<CommandMiddleware>>
     */
    private const array MIDDLEWARE = [
        TargetResolverMiddleware::class,
    ];

    public function register(): void
    {
        $this->app->singleton(DomainRegistry::class, fn () => DomainRegistry::fromBootstrap($this->app->basePath()));
        $this->app->singleton(HandlerRegistry::class);
        $this->app->singleton(ReflectorCache::class);
        $this->app->singleton(ReflectorFactory::class, CachedReflectorFactory::class);
        $this->app->singleton(TargetResolverMiddleware::class);
        $this->app->when(CommandBus::class)->needs('$middleware')->give($this->middleware(...));
        $this->app->scoped(MessageCollector::class);
        $this->app->scoped(CurrentActor::class);
        $this->app->scoped(CommandBus::class);
        $this->app->alias(CommandBus::class, CommandBusContract::class);
    }

    public function boot(DomainRegistry $domains, Dispatcher $events): void
    {
        foreach ($domains->domains() as $domain) {
            $this->loadMigrationsFrom($domain->migrations());

            foreach ($domain->routes() as $routes) {
                $this->loadRoutesFrom($routes);
            }

            foreach ($domain->listeners() as $event => $listeners) {
                foreach ($listeners as $listener) {
                    $events->listen($event, $listener);
                }
            }
        }
    }

    /**
     * @return list<CommandMiddleware>
     */
    private function middleware(): array
    {
        return array_map($this->app->make(...), self::MIDDLEWARE);
    }
}
