<?php

declare(strict_types=1);

namespace Domain\Delegation\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Delegation\Mcp\Tools\DispatchAgentTool;
use Override;

/**
 * The start of a child agent. It writes no line, as the child agent has a place of its own in the chat from its start
 * on.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class StartedAgentMark extends ToolMark
{
    #[Override]
    public function key(): string
    {
        return 'delegation.started_subagent';
    }

    #[Override]
    public function line(): string
    {
        return __('delegation.mcp.tools.dispatch.done');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Agents;
    }

    #[Override]
    public function tools(): array
    {
        return [DispatchAgentTool::class];
    }
}
