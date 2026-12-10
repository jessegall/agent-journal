<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgent;

use App\Agents\AgentCommand;
use App\Drivers\DriverKey;

/**
 * The owner moves an agent to another driver, account or model: another model keeps its session, another account or
 * driver ends it and starts one on the new choice, and an agent with no session starts one.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class SwitchAgentCommand extends AgentCommand
{
    public function __construct(
        public string $agentId,
        public string $accountId,
        public DriverKey $driver,
        public string $model,
    ) {}
}
