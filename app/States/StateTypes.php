<?php

declare(strict_types=1);

namespace App\States;

use App\Events\Hooks\StateTypesRequested;
use App\Sessions\States\ChangeEffortState;
use App\Sessions\States\ChangeModelState;
use App\Sessions\States\ClosingWordsState;
use App\Sessions\States\ProfileState;
use App\Sessions\States\ReadyState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\WorkOccurrenceGuard;
use App\States\StateCatalog\StateTypeRegistry;
use App\States\StateLoading\RegisteredStateType;
use App\Support\Reflector;
use App\Support\StateCatalog\Contracts\StateTypes as StateTypesContract;
use App\Support\Ticks\TickingTypes;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Builds the state type registry on first use, once per worker, and keeps it; a build that fails is tried again next
 * time.
 */
final class StateTypes implements StateTypesContract
{
    /**
     * Core's own states; every domain registers its own when the registry is built.
     */
    private const array CORE_STATES = [
        ReadyState::class,
        ProfileState::class,
        ClosingWordsState::class,
        AnswerAskState::class,
        ReadMessageState::class,
        AnswerMessageState::class,
        ReadSkillState::class,
        ChangeEffortState::class,
        ChangeModelState::class,
        OutputState::class,
        ProjectFolderState::class,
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

    public function ticking(): TickingTypes
    {
        return new TickingTypes($this->registry()->tickingTypeKeys());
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
