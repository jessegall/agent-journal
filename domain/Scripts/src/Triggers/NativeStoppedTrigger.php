<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook NativeStopped: a native agent stopped.
 */
#[ScriptBinding('native.stopped', 'Agent')]
#[WordOf(AgentsDomain::class, 'SubagentStopped', SessionPayload::class)]
final readonly class NativeStoppedTrigger extends HookTrigger {}
