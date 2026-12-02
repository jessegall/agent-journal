<?php

declare(strict_types=1);

namespace App\CommandRules\Execution;

use App\Processes\Data\ExecutionContext;
use App\Processes\Execution\StepStatus;

/**
 * A builtin that ran: its status, the context it leaves and what it printed.
 */
final readonly class BuiltinEnded
{
    public function __construct(
        public BuiltinCall $call,
        public StepStatus $status,
        public ExecutionContext $context,
        public string $stdout,
        public string $stderr,
    ) {}
}
