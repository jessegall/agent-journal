<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentActorType;

/**
 * The actor a chat mark is written for and the subject of their current run.
 */
final class MarkWriter extends JournalDto
{
    /**
     * @param  Actor  $actor
     * @param  AgentActorType  $agents
     * @param  Option<string>  $runSubject  the subject of the writer's run; none outside a run
     */
    public function __construct(
        public readonly Actor $actor,
        private readonly AgentActorType $agents,
        public readonly Option $runSubject,
    ) {}

    /**
     * Whether the mark is written for an agent.
     */
    public function isAgent(): bool
    {
        return $this->agents->includes($this->actor);
    }
}
