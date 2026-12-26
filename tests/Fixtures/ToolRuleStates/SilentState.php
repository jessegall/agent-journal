<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolRuleStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;

/**
 * Refuses tools without saying so beforehand.
 */
#[State(Actor::class, 'fixtures.silent')]
final class SilentState extends ActorState
{
    /**
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        return [StateResponse::deny('No.')];
    }
}
