<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent with nothing to do, with the hardest task it reaches and the project it works in.
 */
final class IdleAgent extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  int  $reach
     * @param  Option<string>  $projectId
     */
    public function __construct(
        public readonly string $actorId,
        public readonly int $reach,
        public readonly Option $projectId = new None(),
    ) {}
}
