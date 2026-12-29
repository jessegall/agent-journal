<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Container\Container;
use ReflectionClass;

/**
 * Has the container make its shared services anew, as it does for each request of the server. In a test many requests and
 * commands go through one application, and what a test puts in place has to reach every service that is made after it.
 */
trait ForgetsSharedServices
{
    /**
     * Forgets the services that only read. One that holds state, such as who acts, stays as the test left it.
     */
    protected function forgetSharedServices(): void
    {
        foreach (self::sharedIn($this->app) as $service) {
            // A service shared under its contract is judged by the class of the object the container holds.
            if ($this->app->resolved($service) && self::onlyReads($service, $this->app)) {
                $this->app->forgetInstance($service);
            }
        }
    }

    /**
     * Whether the object the container holds under the name is of a readonly class.
     */
    private static function onlyReads(string $service, Container $container): bool
    {
        $held = Closure::bind(static fn (): array => $container->instances, null, Container::class)();

        return isset($held[$service]) && new ReflectionClass($held[$service])->isReadOnly();
    }

    /**
     * The names under which the container shares something within a request, which it keeps to itself.
     *
     * @return list<string>
     */
    private static function sharedIn(Container $container): array
    {
        return Closure::bind(static fn (): array => $container->scopedInstances, null, Container::class)();
    }
}
