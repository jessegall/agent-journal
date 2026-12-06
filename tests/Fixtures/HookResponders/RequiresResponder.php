<?php

declare(strict_types=1);

namespace Tests\Fixtures\HookResponders;

use App\Agents\Dtos\AgentText;
use App\Drivers\Hooks\Contracts\HookResponder;
use App\States\Decisions\StateReplyDecision;

/**
 * A refusal a trait gives for the responders that use it, which the hook answer test admits.
 *
 * @phpstan-require-implements HookResponder
 */
trait RequiresResponder
{
    public function refuse(): StateReplyDecision
    {
        return StateReplyDecision::deny(AgentText::of('core.stop.refused', ['conditions' => '']));
    }
}
