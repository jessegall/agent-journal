<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * The terminal that ran an agent whose program ended, as the chat of the agent stood when it was asked to go on.
 */
final class AtPreviousHost extends JournalDto implements AgentPlace
{
    public function __construct(
        public readonly string $chatId,
        public readonly string $lastRunId,
        public readonly int $version,
    ) {}
}
