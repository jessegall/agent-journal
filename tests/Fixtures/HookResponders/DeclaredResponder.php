<?php

declare(strict_types=1);

namespace Tests\Fixtures\HookResponders;

use App\Drivers\Hooks\Contracts\HookResponder;
use App\States\Decisions\MessageLine;
use App\Agents\Data\AgentText;

/**
 * Answers with a line as a HookResponder, which the hook answer test lets through.
 */
final class DeclaredResponder implements HookResponder
{
    use RequiresResponder;

    public function line(): MessageLine
    {
        return new MessageLine('core.stop.checks_running');
    }
}
