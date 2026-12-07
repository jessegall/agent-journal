<?php

declare(strict_types=1);

namespace App\Agents\Commands\RenameAgent;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/** @extends AgentCommand<null> */
#[HandledBy(RenameAgentHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class RenameAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $name) {}
}
