<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentDispatch;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Enums\DispatchSetting;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * The owner sets one of an agent's dispatch rights, which stays set across later profile revisions.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::ConfigureAgentDispatch)]
final readonly class SetAgentDispatchCommand extends AgentCommand
{
    public function __construct(
        public string $agentId,
        public DispatchSetting $setting,
        public bool $isEnabled,
    ) {}
}
