<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReleaseStopHold;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The owner releases one exact hold of an agent's running session, named by its id, so the agent may stop again with
 * its failures counted afresh.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(ReleaseStopHoldHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class ReleaseStopHoldCommand extends SessionCommand
{
    public function __construct(
        public string $agentId,
        public string $holdId,
    ) {}
}
