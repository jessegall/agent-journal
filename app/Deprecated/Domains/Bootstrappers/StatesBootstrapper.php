<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Bootstrappers;

use App\Agents\Events\StateTypesRequested;
use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Domains\Contracts\DomainBootstrapper;
use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use Closure;
use Illuminate\Container\Container as ContainerInstance;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Hands the domain's agent states to the state registry whenever it is built. A listed domain's states are wrapped with
 * the domain so they run only while it is available; a module installed outside the domain list has no switch, so its
 * states are registered as they are.
 *
 * @deprecated
 */
final readonly class StatesBootstrapper implements DomainBootstrapper
{
    public function __construct(private Dispatcher $events, private Container $container) {}

    public function __invoke(DomainEntry $domain): void
    {
        $this->events->listen(
            StateTypesRequested::class,
            fn (StateTypesRequested $event) => $this->registerStates($domain, $event),
        );
    }

    /**
     * @param  Closure(): DomainAvailability  $availability
     */
    private function switchableType(
        bool $isSwitchable,
        RegisteredStateType $type,
        Closure $availability,
        DomainEntry $domain,
    ): RegisteredStateType {
        if (! $isSwitchable) {
            return $type;
        }

        return $type->switchedBy(fn (): bool => $availability()->isEnabled($domain->name));
    }

    /**
     * Registers the domain's states for the request, each switched off with its domain when the domain is switchable.
     */
    private function registerStates(DomainEntry $domain, StateTypesRequested $event): void
    {
        $switchable = $this->container->make(DomainRegistry::class)->has($domain->name);

        foreach ($domain->states() as $stateClass) {
            $type = RegisteredStateType::of($stateClass);

            $event->registry->register($this->switchableType($switchable, $type, self::availability(...), $domain));
        }
    }

    /**
     * Which domains are switched on, read when a state asks, never kept.
     */
    private static function availability(): DomainAvailability
    {
        return ContainerInstance::getInstance()->make(DomainAvailability::class);
    }
}
