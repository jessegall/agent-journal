<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook SessionResumed.
 */
#[TriggeredBy(HookType::SessionResumed, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::SessionResumed->name, SessionPayload::class)]
final readonly class SessionResumedTrigger extends HookTrigger {}
