<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook NativeStarted: a native agent started.
 */
#[TriggeredBy(HookType::NativeStarted, 'Agent')]
#[WordOf(AgentsDomain::class, 'SubagentStarted', SessionPayload::class)]
final readonly class NativeStartedTrigger extends HookTrigger {}
