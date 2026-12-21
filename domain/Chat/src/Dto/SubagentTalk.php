<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentMessageContent;

/**
 * Something the agent of a chat and its subagent wrote each other, with the subagent.
 */
final class SubagentTalk extends JournalDto
{
    public function __construct(
        public readonly SubagentMessageContent $content,
        public readonly AgentContract $subagent,
    ) {}
}
