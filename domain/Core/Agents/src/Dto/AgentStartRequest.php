<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;

/**
 * What a start driver decides on: who starts the agent, where, on which choices, and the agent that is there already.
 */
final class AgentStartRequest extends JournalDto
{
    /**
     * @param  Actor  $actor
     * @param  AgentPlace  $place
     * @param  NewAgentData|ResumeAgentData|NativeSubagentData  $data
     * @param  Option<AgentContract>  $existing
     * @param  Option<AgentContract>  $host  the agent whose program started it
     */
    public function __construct(
        public readonly Actor $actor,
        public readonly AgentPlace $place,
        public readonly NewAgentData|ResumeAgentData|NativeSubagentData $data,
        public readonly Option $existing = new None(),
        public readonly Option $host = new None(),
    ) {}
}
