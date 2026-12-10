<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\StateTypeCatalogue as StateTypeCatalogueContract;
use App\Deprecated\States\Contracts\Work\WorkOccurrenceGuard;
use App\Deprecated\States\StateCatalog\StateTypeRegistry;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Ticks\TickingTypeList;
use Illuminate\Contracts\Container\Container;

/**
 * Answers questions about the registered state types from the registry the container builds once per worker
 * (StateTypeRegistryBuilder); a build that fails is tried again next time.
 *
 * @deprecated
 */
final readonly class StateTypeCatalogue implements StateTypeCatalogueContract
{
    public function __construct(private Container $container) {}

    /**
     * The registry of every state type, built once by the container the first time it is asked for.
     */
    public function registry(): StateTypeRegistry
    {
        return $this->container->make(StateTypeRegistry::class);
    }

    /**
     * The key the state class declares on its #[StateType]: the one place a state's key is read off its class.
     *
     * @param  class-string<AgentState>  $class
     */
    public static function keyOf(string $class): string
    {
        return Reflector::of($class)->attribute(StateType::class)->key;
    }

    /**
     * The schema version a frame of the state type is saved under.
     */
    public function schemaVersionOf(string $typeKey): int
    {
        return $this->registry()->get($typeKey)->schemaVersion;
    }

    /**
     * The guard that checks the work of a ticking state type is still live.
     */
    public function occurrenceGuardOf(string $typeKey): WorkOccurrenceGuard
    {
        return $this->container->make($this->registry()->get($typeKey)->tickGuard());
    }

    public function ticking(): TickingTypeList
    {
        return new TickingTypeList($this->registry()->tickingTypeKeys());
    }
}
