<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A user switched what an agent may do.
 */
final readonly class AgentAbilitiesSwitched implements BusMessage
{
    public function __construct(
        public string $actorId,
        public bool $startsAgents,
        public bool $answersChildQuestions,
        public bool $hearsJournalErrors,
    ) {}
}
