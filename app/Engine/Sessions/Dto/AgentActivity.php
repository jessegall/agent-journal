<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;

/**
 * Whether an agent works now: a turn that holds its lock, an open run, or commands it runs in the background.
 */
final class AgentActivity extends JournalDto
{
    public function __construct(
        public readonly bool $isTurnFree,
        public readonly bool $hasOpenRun,
        public readonly int $backgroundCommands,
    ) {}

    /**
     * Whether the agent works in any of these ways.
     */
    public function isBusy(): bool
    {
        return ! $this->isTurnFree || $this->hasOpenRun || $this->backgroundCommands > 0;
    }
}
