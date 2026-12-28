<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Data\JournalDto;

/**
 * A job of several that a child agent does now: its role, the agent and the inbox their starter shares with it.
 */
final class StartedJob extends JournalDto
{
    public function __construct(
        public readonly string $role,
        public readonly string $agentId,
        public readonly string $name,
        public readonly string $inboxId,
    ) {}
}
