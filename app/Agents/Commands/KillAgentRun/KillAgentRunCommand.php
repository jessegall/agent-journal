<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The restart's turn did not end in time: its run is ended at once.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(KillAgentRunHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class KillAgentRunCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $restartId) {}
}
