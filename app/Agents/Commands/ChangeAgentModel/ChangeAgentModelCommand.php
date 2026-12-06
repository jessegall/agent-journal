<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentModel;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * The owner runs the agent's session at another model from its next run on.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class ChangeAgentModelCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $sessionId, public string $model) {}
}
