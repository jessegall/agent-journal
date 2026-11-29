<?php

declare(strict_types=1);

namespace App\Agents\Commands\DecideAgentDispatch;

use App\Agents\Commands\DispatchAgent\Support\DispatchReceipt;
use App\Agents\Enums\AccessType;
use App\Agents\Enums\DispatchDecision;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentMaintenancePolicy;
use App\Support\Command;

/**
 * The owner approves or declines a subagent a parent asked for on another project, exactly as shown: Approve starts that
 * subagent once, Decline starts nothing. The answer is the started subagent's receipt, none for a decline.
 *
 * @extends Command<DispatchReceipt|null>
 */
#[Authorize(AgentMaintenancePolicy::class, AccessType::Create)]
final readonly class DecideAgentDispatchCommand extends Command
{
    public function __construct(
        public string $dispatchRequestId,
        public string $digest,
        public DispatchDecision $decision,
    ) {}
}
