<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchSubagent;

use App\Agents\Data\DispatchedAgentData;
use App\Agents\Dtos\AgentDispatch;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;

/**
 * An agent dispatches a child agent: the child starts as any agent does, the two share an inbox and the brief is the
 * first message in it, all in one transaction.
 *
 * @extends Command<DispatchedAgentData>
 */
#[RepeatableRead]
#[RetainedActorRequestKey]
#[Authorize(AgentPolicy::class, AccessType::Create)]
final readonly class DispatchSubagentCommand extends Command
{
    public function __construct(public AgentDispatch $dispatch) {}
}
