<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * The run and the turn in which an agent was shown messages.
 */
final class TurnPresentation extends JournalDto
{
    public function __construct(
        public readonly RunOrigin $origin,
        public readonly string $turnId,
    ) {}
}
