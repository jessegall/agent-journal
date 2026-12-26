<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolRuleStates;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;

/**
 * Follows tools, and says beforehand that it refuses none.
 */
#[State(Actor::class, 'fixtures.speaking')]
final class SpeakingState extends ActorState implements ToolRuleSource
{
    use HasNoToolRules;

    public int $tools = 0;

    /**
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        $this->tools++;

        return [];
    }
}
