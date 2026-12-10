<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\CallStages;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\States\HookReply;
use App\Deprecated\Drivers\Hooks\CallStages\HookCallStage;

/**
 * A hook call with the reply the driver gets, ready to be saved with its stack.
 *
 * @deprecated
 */
final readonly class RenderedCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRecord $record,
        public HookReply $hookReply,
        public DriverReply $reply,
    ) {}
}
