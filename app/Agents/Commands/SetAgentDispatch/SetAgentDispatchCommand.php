<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentDispatch;

use App\Agents\Enums\AccessType;
use App\Agents\Enums\DispatchSetting;
use App\Agents\Policies\AgentDispatchSettingsPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;

/**
 * The owner sets one of an agent's dispatch rights, which stays set across later profile revisions.
 *
 * @extends Command<null>
 */
#[Authorize(AgentDispatchSettingsPolicy::class, AccessType::Edit)]
final readonly class SetAgentDispatchCommand extends Command
{
    public function __construct(
        public string $agentId,
        public DispatchSetting $setting,
        public bool $isEnabled,
    ) {}
}
