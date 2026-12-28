<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;

/**
 * An agent another one started, with the user it works for.
 */
final class StartedAgentOwner extends JournalDto
{
    public function __construct(public readonly string $agentId, public readonly string $userId) {}
}
