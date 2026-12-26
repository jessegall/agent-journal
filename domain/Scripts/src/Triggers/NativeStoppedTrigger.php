<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook NativeStopped: a native agent stopped.
 */
#[TriggeredBy(HookType::NativeStopped, 'Agent')]
#[WordOf(AgentsDomain::class, 'SubagentStopped', SessionPayload::class)]
final readonly class NativeStoppedTrigger extends HookTrigger {}
