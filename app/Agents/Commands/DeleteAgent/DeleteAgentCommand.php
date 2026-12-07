<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeleteAgent;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * Deletes an agent: it is retired and leaves every list, while its row, sessions and history stay.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(DeleteAgentHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class DeleteAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
