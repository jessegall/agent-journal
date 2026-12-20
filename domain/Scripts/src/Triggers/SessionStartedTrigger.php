<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook SessionStarted.
 */
#[TriggeredBy(HookType::SessionStarted, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::SessionStarted->name, SessionPayload::class)]
final readonly class SessionStartedTrigger extends HookTrigger {}
