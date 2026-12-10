<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchSubagent;

use App\Agents\AgentCommand;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Dtos\AgentDispatch;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;

/**
 * An agent dispatches a child agent: the child starts as any agent does, the two share an inbox and the brief is the
 * first message in it, all in one transaction. Starting the agent reads its parent's live session. Opening the pair
 * inbox reads existing memberships.
 *
 * @extends AgentCommand<DispatchedAgentData>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class DispatchSubagentCommand extends AgentCommand
{
    public function __construct(public AgentDispatch $dispatch) {}
}
