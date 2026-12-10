<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\StateAnswer;

/**
 * A test state that lets every tool through, so the walk stops at it.
 */
#[StateType('shelves.note')]
final class ShelfNoteState extends ActorState
{
    /**
     * @return iterable<StateAnswer>
     */
    public function onToolRequested(HookCall $call): iterable
    {
        yield StateAnswer::allow();
    }
}
