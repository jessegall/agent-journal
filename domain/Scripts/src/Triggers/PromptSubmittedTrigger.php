<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\PromptPayload;

/**
 * The hook PromptSubmitted.
 */
#[TriggeredBy(HookType::PromptSubmitted, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::PromptSubmitted->name, PromptPayload::class)]
final readonly class PromptSubmittedTrigger extends HookTrigger {}
