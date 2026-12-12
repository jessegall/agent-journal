<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\StateResponse;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Enums\HookType;

/**
 * A test state that lets every tool through, so the walk stops at it.
 */
#[StateType('boxes.note')]
final class BoxNoteState extends ActorState
{
    /**
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        yield StateResponse::allow();
    }
}
