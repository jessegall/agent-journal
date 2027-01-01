<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Contracts\PlaceOnUsersMachine;

/**
 * The place where another agent runs now, such as a terminal on the user's machine.
 */
final class BesideRun extends JournalDto implements PlaceOnUsersMachine
{
    /**
     * @param  RunOrigin  $origin  the run it starts beside
     * @param  bool  $isInCopy  whether it works in a copy of the project of its own
     * @param  Option<string>  $commit  where a new copy of its own starts; none for where the other agent stands
     */
    public function __construct(
        public readonly RunOrigin $origin,
        public readonly bool $isInCopy = false,
        public readonly Option $commit = new None(),
    ) {}
}
