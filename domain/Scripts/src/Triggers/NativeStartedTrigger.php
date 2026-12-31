<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook NativeStarted: a native agent started.
 */
#[ScriptBinding('native.started', 'Agent')]
#[WordOf(AgentsDomain::class, 'SubagentStarted', SessionPayload::class)]
final readonly class NativeStartedTrigger extends HookTrigger {}
