<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Events\StateTypesRequested;
use App\Deprecated\Sessions\States\ProfileState;
use App\Deprecated\States\StateCatalog\StateTypeRegistry;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use Illuminate\Contracts\Events\Dispatcher;
use App\Deprecated\States\RootState;
use App\Deprecated\States\ScriptState;
use App\Deprecated\States\MessageRootState;
use App\Deprecated\States\ProjectRootState;
use App\Deprecated\States\ToolWorkRootState;
use App\Deprecated\States\ReadMessageState;
use App\Deprecated\States\ReplyMessageState;
use App\Deprecated\States\ReadSkillState;
use App\Deprecated\States\OutputState;
use App\Deprecated\States\ClassifyShellCommandState;
use App\Deprecated\States\CreateReaderState;
use App\Deprecated\States\ProjectState;
use App\Deprecated\States\RestartState;
use App\Deprecated\States\StopHoldState;
use App\Deprecated\States\TurnState;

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
