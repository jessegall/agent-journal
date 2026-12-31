<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A user switched what an agent may do.
 */
final readonly class AgentAbilitiesSwitched extends AgentUpdated
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  bool  $startsAgents
     * @param  bool  $answersChildQuestions
     * @param  bool  $hearsJournalErrors
     */
    public function __construct(
        string $agentId,
        string $actorId,
        int $number,
        string $name,
        public bool $startsAgents,
        public bool $answersChildQuestions,
        public bool $hearsJournalErrors,
    ) {
        parent::__construct($agentId, $actorId, $number, $name);
    }
}
