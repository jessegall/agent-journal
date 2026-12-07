<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentRunSettings;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner runs the agent's session at another model, another effort or both from its next run on; a setting left
 * out keeps its value.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(ChangeAgentRunSettingsHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class ChangeAgentRunSettingsCommand extends AgentCommand
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string|null $model = null,
        public string|null $effort = null,
    ) {}
}
