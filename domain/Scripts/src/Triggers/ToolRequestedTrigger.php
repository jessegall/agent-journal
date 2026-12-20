<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentsDomain;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\ToolPayload;

/**
 * The hook ToolRequested.
 */
#[TriggeredBy(HookType::ToolRequested, 'Agent')]
#[WordOf(AgentsDomain::class, HookType::ToolRequested->name, ToolPayload::class)]
final readonly class ToolRequestedTrigger extends HookTrigger {}
