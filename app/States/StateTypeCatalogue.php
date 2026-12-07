<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Events\StateTypesRequested;
use App\Scripts\States\ProfileScriptState;
use App\Sessions\States\ProfileState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateTypeCatalogue as StateTypeCatalogueContract;
use App\States\Contracts\Work\WorkOccurrenceGuard;
use App\States\StateCatalog\StateTypeRegistry;
use App\States\StateLoading\RegisteredStateType;
use App\Support\Reflection\Reflector;
use App\Support\Ticks\TickingTypeList;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Builds the state type registry on first use, once per worker, and keeps it; a build that fails is tried again next
 * time.
 */
final class StateTypeCatalogue implements StateTypeCatalogueContract
{
    /**
     * Core's own states; every domain registers its own when the registry is built.
     */
    private const array CORE_STATES = [
        RootState::class,
        ProfileState::class,
        ProfileScriptState::class,
        MessageRootState::class,
        ProjectRootState::class,
        ToolWorkRootState::class,
        ReadMessageState::class,
        ReplyMessageState::class,
        ReadSkillState::class,
        OutputState::class,
        ClassifyShellCommandState::class,
        CreateReaderState::class,
        ProjectState::class,
        RestartState::class,
        StopHoldState::class,
        TurnState::class,
    ];

    private StateTypeRegistry|null $registry = null;

    public function __construct(
        private readonly Dispatcher $events,
        private readonly Container $container,
    ) {}

    public function registrationSnapshot(): StateTypeRegistry
    {
        return $this->registry ?? $this->build();
    }

    public function registry(): StateTypeRegistry
    {
        return $this->registry ??= $this->build();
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

    private function build(): StateTypeRegistry
    {
        $registry = new StateTypeRegistry();

        foreach (self::CORE_STATES as $stateClass) {
            $registry->register(RegisteredStateType::of($stateClass));
        }

        $this->events->dispatch(new StateTypesRequested($registry));
        $registry->freeze();

        return $registry;
    }
}
