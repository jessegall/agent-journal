<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\SessionPayload;

/**
 * The hook SessionEnded.
 */
#[ScriptBinding('session.ended', 'Agent')]
#[WordOf(AgentsDomain::class, HookType::SessionEnded->name, SessionPayload::class)]
final readonly class SessionEndedTrigger extends HookTrigger {}
