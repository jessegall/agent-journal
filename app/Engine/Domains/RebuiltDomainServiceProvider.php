<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Bus\MessageCollector;
use App\Engine\Bus\TargetResolver;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

/**
 * Boots the engine and the domains built on it: the bus and its parts, and each registered domain's migrations, route
 * files and listeners, as the domain lists them.
 */
final class RebuiltDomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DomainRegistry::class, fn () => DomainRegistry::fromBootstrap($this->app->basePath()));
        $this->app->singleton(HandlerRegistry::class);
        $this->app->singleton(TargetResolver::class);
        $this->app->scoped(MessageCollector::class);
        $this->app->scoped(CurrentActor::class);
        $this->app->scoped(CommandBus::class);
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
}
