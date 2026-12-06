<?php

declare(strict_types=1);

namespace App\Agents\Commands\HoldAgentStack;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\States\Data\StackTarget;

/**
 * A user keeps an agent's stack of one session, open or closed, and its hook calls past their retention, to
 * investigate it.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::ChangeAgentCleanup)]
final readonly class HoldAgentStackCommand extends AgentCommand
{
    public function __construct(public StackTarget $target) {}
}
