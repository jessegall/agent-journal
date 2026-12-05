<?php

declare(strict_types=1);

namespace Tests\Fixtures\HookResponders;

use App\States\Decisions\Decision;
use App\Agents\Data\AgentText;

/**
 * Turns a stop into a refusal without being a HookResponder, which the hook answer test refuses.
 */
final class UndeclaredResponder
{
    public function refuse(): Decision
    {
        return Decision::deny(AgentText::of('core.stop.refused', ['conditions' => '']));
    }
}
