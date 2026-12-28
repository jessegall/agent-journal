<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * The place where another agent runs now, such as a terminal on the user's machine.
 */
final class BesideRun extends JournalDto implements AgentPlace
{
    /**
     * @param  RunOrigin  $origin  the run it starts beside
     * @param  bool  $isInCopy  whether it works in a copy of the project of its own
     */
    public function __construct(
        public readonly RunOrigin $origin,
        public readonly bool $isInCopy = false,
    ) {}
}
