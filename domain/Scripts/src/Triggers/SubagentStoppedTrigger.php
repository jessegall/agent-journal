<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook SubagentStopped: a native subagent of the agent's driver stopped.
 */
#[TriggeredBy(HookType::SubagentStopped, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::SubagentStopped->name, SessionPayload::class)]
final readonly class SubagentStoppedTrigger extends HookTrigger {}
