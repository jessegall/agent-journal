<?php

declare(strict_types=1);

namespace App\Agents\Commands\RestartAgent;

use App\Agents\AgentCommand;
use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Enums\RestartSetting;

/**
 * Settings of the agent changed: its running session restarts on them, after the turn it runs stops, or at once when
 * it runs none. It answers the restart's id, or none when the agent runs no session.
 *
 * @extends AgentCommand<string>
 *
 * @deprecated
 */
final readonly class RestartAgentCommand extends AgentCommand
{
    /**
     * @param  list<RestartSetting>  $settings
     */
    public function __construct(
        public string $agentId,
        public array $settings,
        public AgentProjectChangeData|null $projectChange = null,
    ) {}
}
