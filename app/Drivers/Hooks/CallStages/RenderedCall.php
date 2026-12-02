<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\CallStages;

use App\Agents\Models\AgentStackRow;
use App\Drivers\Hooks\DriverReply;
use App\States\HookAnswer;

/**
 * A hook call with the reply the driver gets, ready to be saved with its stack.
 */
final readonly class RenderedCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRow $row,
        public HookAnswer $answer,
        public DriverReply $reply,
    ) {}
}
