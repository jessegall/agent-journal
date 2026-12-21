<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Chat\Data\SubagentStateData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentMessageContent;

/**
 * Something the agent of a chat and its subagent wrote each other, with the subagent.
 */
final class SubagentTalk extends JournalDto
{
    /**
     * @param  SubagentMessageContent  $content
     * @param  AgentContract  $subagent
     * @param  Option<SubagentStateData>  $state  how the subagent is doing, for its job
     */
    public function __construct(
        public readonly SubagentMessageContent $content,
        public readonly AgentContract $subagent,
        public readonly Option $state,
    ) {}
}
