<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;

/**
 * Lets an agent read its overview, so its session goes on as that of an agent that did what it was told first.
 */
trait ReadsOverview
{
    protected function readOverviewAs(Actor $agent): void
    {
        $call = new HookCall(
            'PostToolUse',
            [],
            ToolType::Journal,
            toolName: new Some('mcp__journal__'.ReadOverviewTool::NAME),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
