<?php

declare(strict_types=1);

namespace App\Agents\Commands\RenameAgent;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/** @extends AgentCommand<null> */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class RenameAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $name) {}
}
