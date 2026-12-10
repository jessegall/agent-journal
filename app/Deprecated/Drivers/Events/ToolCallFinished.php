<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Events;

use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Inputs\Data\ToolResult;
use App\Deprecated\Drivers\Events\DriverEvent;

/**
 * An agent's tool call finished, raised inside the hook call after the replay check: listeners record what the call
 * proves, such as a full read of a file, and change nothing about the answer.
 *
 * @deprecated
 */
final readonly class ToolCallFinished implements DriverEvent
{
    public function __construct(
        public StackTarget $target,
        public ToolResult $finishedTool,
    ) {}
}
