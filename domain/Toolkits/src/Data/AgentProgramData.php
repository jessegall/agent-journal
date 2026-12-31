<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;

/**
 * A program a user allowed for an agent.
 */
final class AgentProgramData extends JournalData
{
    public function __construct(
        public readonly string $agentActorId,
        public readonly string $program,
        public readonly string $allowedByActorId,
    ) {}
}
