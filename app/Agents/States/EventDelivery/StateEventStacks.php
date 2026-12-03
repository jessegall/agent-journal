<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRow;
use App\Scripts\States\ProfileScriptState;
use App\States\AgentStack;
use App\States\Contracts\Events\Event;
use App\States\Contracts\StateTypes;
use App\States\Contracts\Work\BaseState;
use App\States\Data\StackTarget;
use App\States\Declarations\StateMethods;
use App\States\RootState;
use App\States\StackRestorer;
use App\States\StateLoading\RegisteredStateType;
use App\States\StateTypes as StateTypeKeys;
use App\Support\Reflection\Reflector;
use PhpOption\None;
use PhpOption\Option;

/**
 * Restores only captured event targets, under the caller's stack transaction.
 */
final readonly class StateEventStacks
{
    public function __construct(
        private StackRestorer $restorer,
        private StateTypes $types,
        private StateMethods $methods,
    ) {}

    /**
     * @return list<StackTarget>
     */
    public function listeningTo(Event $event): array
    {
        $listening = array_filter(
            $this->types->registry()->types(),
            fn (RegisteredStateType $type) => $this->methods->methodFor($type->stateClass, $event)->isDefined(),
        );

        $typeKeys = array_values(array_map(fn (RegisteredStateType $type) => $type->key, $listening));

        if ($typeKeys === []) {
            return [];
        }

        if (array_any($listening, fn (RegisteredStateType $type) => Reflector::extendsType($type->stateClass, BaseState::class))) {
            $typeKeys[] = StateTypeKeys::keyOf(RootState::class);
        }

        return AgentStackRow::targetsHolding(array_values(array_unique($typeKeys)));
    }

    public function holdsScript(StackTarget $target): bool
    {
        $type = StateTypeKeys::keyOf(ProfileScriptState::class);

        return AgentStackRow::findActiveFor($target)
            ->map(fn (AgentStackRow $row) => $row->frames->holdAnyOf([$type]))
            ->getOrElse(false);
    }

    /**
     * @return Option<AgentStack>
     */
    public function restoreActive(StateEventDispatch $dispatch, StackTarget $target): Option
    {
        $dispatch->assertTargetGranted($target);

        if (! AgentSession::hasLockedRunningTarget($target)) {
            return None::create();
        }

        return AgentStackRow::findLockedActiveAuthorizedFor($target)->map(
            fn (AgentStackRow $row) => $this->restorer->restore($row->frames, $row->target),
        );
    }
}
