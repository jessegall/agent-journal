<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentRunSettings;

use App\Agents\AgentCommand;

/**
 * The owner runs the agent's session at another model, another effort or both from its next run on; a setting left
 * out keeps its value.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class ChangeAgentRunSettingsCommand extends AgentCommand
{
    public function __construct(
        public string $sessionId,
        public string|null $model = null,
        public string|null $effort = null,
    ) {}
}
