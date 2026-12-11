<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\StopRequested;
use Domain\Tasks\Events\TaskStarted as Started;

/**
 * Hook and listener methods a state can inherit or replace.
 */
trait InheritedHandlers
{
    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        return StateReplyDecision::delegate();
    }

    public function onTaskStarted(Started $event): void {}
}
