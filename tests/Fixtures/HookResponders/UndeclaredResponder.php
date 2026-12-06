<?php

declare(strict_types=1);

namespace Tests\Fixtures\HookResponders;

use App\States\Decisions\StateReplyDecision;
use App\Agents\Dtos\AgentText;

/**
 * Turns a stop into a refusal without being a HookResponder, which the hook answer test refuses.
 */
final class UndeclaredResponder
{
    public function refuse(): StateReplyDecision
    {
        return StateReplyDecision::deny(AgentText::of('core.stop.refused', ['conditions' => '']));
    }
}
