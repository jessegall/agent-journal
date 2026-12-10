<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Events\StateTypesRequested;
use App\Sessions\States\ProfileState;
use App\States\StateCatalog\StateTypeRegistry;
use App\States\StateLoading\RegisteredStateType;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Builds the registry of every state type once, from Core's own states and those each domain registers when asked;
 * only the container's binding of StateTypeRegistry and the listener wiring at boot run it.
 *
 * @deprecated
 */
final readonly class StateTypeRegistryBuilder
{
    /**
     * Core's own states; every domain registers its own when the registry is built.
     */
    private const array CORE_STATES = [
        RootState::class,
        ProfileState::class,
        ScriptState::class,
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

    public function __construct(private Dispatcher $events) {}

    public function build(): StateTypeRegistry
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
