<?php

declare(strict_types=1);

namespace App\Drivers\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Data\StackTarget;
use App\Support\Inputs\Data\ToolResult;

/**
 * An agent's tool call finished, raised inside the hook call after the replay check: listeners record what the call
 * proves, such as a full read of a file, and change nothing about the answer.
 */
final readonly class ToolCallFinished implements DriverEvent
{
    use DefersUntilCommit;

    public function __construct(
        public StackTarget $target,
        public ToolResult $finishedTool,
    ) {}
}
