<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\ToolPayload;

/**
 * The hook ToolFinished.
 */
#[TriggeredBy(HookType::ToolFinished, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::ToolFinished->name, ToolPayload::class)]
final readonly class ToolFinishedTrigger extends HookTrigger {}
