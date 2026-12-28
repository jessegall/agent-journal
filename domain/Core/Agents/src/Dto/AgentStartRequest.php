<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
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
     * @param  NewAgentData|ResumeAgentData  $data
     * @param  Option<AgentContract>  $existing
     */
    public function __construct(
        public readonly Actor $actor,
        public readonly AgentPlace $place,
        public readonly NewAgentData|ResumeAgentData $data,
        public readonly Option $existing = new None(),
    ) {}
}
