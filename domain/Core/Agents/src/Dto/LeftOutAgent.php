<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * An agent that did not get a message sent to several, by its name or as the sender named it, and why.
 */
final class LeftOutAgent extends JournalDto
{
    public function __construct(public readonly string $agent, public readonly string $reason) {}
}
