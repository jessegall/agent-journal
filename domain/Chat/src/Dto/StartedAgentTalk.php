<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Chat\Data\StartedAgentStateData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\WorkMessageContent;

/**
 * Something the agent of a chat and its child agent wrote each other, with the child agent.
 */
final class StartedAgentTalk extends JournalDto
{
    /**
     * @param  WorkMessageContent  $content
     * @param  AgentContract  $child
     * @param  Option<StartedAgentStateData>  $state  how the child agent is doing, for its job
     */
    public function __construct(
        public readonly WorkMessageContent $content,
        public readonly AgentContract $child,
        public readonly Option $state,
    ) {}
}
