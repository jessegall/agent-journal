<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook SubagentStarted: a native subagent of the agent's driver started.
 */
#[TriggeredBy(HookType::SubagentStarted, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::SubagentStarted->name, SessionPayload::class)]
final readonly class SubagentStartedTrigger extends HookTrigger {}
